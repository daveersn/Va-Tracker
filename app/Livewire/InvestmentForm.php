<?php

namespace App\Livewire;

use App\Actions\PreviewInvestment;
use App\Actions\SaveInvestment;
use App\Models\Investment;
use App\Models\Plan;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.app')]
class InvestmentForm extends Component
{
    public Plan $plan;

    public ?Investment $investment = null;

    public string $period = '';

    public string $unit_price = '';

    public string $price_date = '';

    public string $purchased_quantity = '';

    #[Locked]
    public bool $showResult = false;

    /** @var array{fingerprint: string, period: string, unit_price: string, price_date: string, snapshot: array<string, int|string|bool>}|null */
    #[Locked]
    public ?array $calculation = null;

    public function mount(Plan $plan, ?Investment $investment = null): void
    {
        abort_unless((int) $plan->user_id === (int) auth()->id() && $plan->status === 'active', 404);
        $investment = $investment?->exists ? $investment : null;
        $plan->load(['latestInvestment', 'latestSale']);
        $latest = $plan->latestOperation();
        abort_if($investment !== null && (! $latest instanceof Investment || ! $latest->is($investment)), 404);

        $this->plan = $plan;
        $this->investment = $investment;
        $this->period = $investment?->period->format('Y-m')
            ?? substr(max($plan->firstRecordablePeriod(), now()->startOfMonth()->toDateString()), 0, 7);
        $this->price_date = $investment?->price_date->toDateString() ?? today()->toDateString();
        $this->unit_price = $investment === null ? '' : str_replace('.', ',', $investment->unit_price);
        $this->purchased_quantity = (string) ($investment?->purchased_quantity ?? '');
    }

    public function calculate(): void
    {
        $this->resetErrorBag();
        $this->calculation = PreviewInvestment::run(auth()->user(), $this->plan, $this->input(), $this->investment);
        $this->purchased_quantity = (string) $this->calculation['snapshot']['purchased_quantity'];
        $this->showResult = true;
        $this->dispatch('investment-result');
    }

    public function changePrice(): void
    {
        $this->showResult = false;
        $this->calculation = null;

        if ($this->investment === null) {
            $this->purchased_quantity = '';
        }

        $this->resetErrorBag();
        $this->dispatch('investment-price');
    }

    public function updatedPurchasedQuantity(): void
    {
        if (! $this->showResult) {
            return;
        }

        $this->calculation = null;
        $this->resetErrorBag();

        if (trim($this->purchased_quantity) === '') {
            $this->addError('purchased_quantity', 'Indica le quote acquistate. Usa 0 se non hai acquistato.');

            return;
        }

        $this->calculation = PreviewInvestment::run(auth()->user(), $this->plan, $this->input(), $this->investment);
    }

    public function save(): void
    {
        if (! $this->showResult || $this->calculation === null) {
            $this->addError('expected_fingerprint', 'Controlla il riepilogo prima di salvare.');

            return;
        }

        try {
            SaveInvestment::run(auth()->user(), $this->plan, $this->input(), $this->calculation['fingerprint'], $this->investment);
        } catch (ValidationException $exception) {
            if ($exception->validator->errors()->has('expected_fingerprint')) {
                $this->calculation = null;
            }

            throw $exception;
        }

        session()->flash('status', $this->investment === null ? 'Registrazione salvata.' : 'Registrazione aggiornata.');
        $this->redirectRoute('plans.show', ['plan' => $this->plan]);
    }

    public function render(): View
    {
        return view('livewire.investment-form', [
            'instrument' => $this->plan->instrument,
            'minimumPeriod' => substr($this->plan->firstRecordablePeriod(), 0, 7),
        ])->title($this->investment ? 'Correggi registrazione' : 'Registra il mese');
    }

    /** @return array{period: string, unit_price: string, price_date: string, purchased_quantity: string} */
    private function input(): array
    {
        return [
            'period' => trim($this->period),
            'unit_price' => str_replace(',', '.', trim($this->unit_price)),
            'price_date' => $this->price_date,
            'purchased_quantity' => trim($this->purchased_quantity),
        ];
    }
}
