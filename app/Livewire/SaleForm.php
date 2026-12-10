<?php

namespace App\Livewire;

use App\Actions\PreviewSale;
use App\Actions\SaveSale;
use App\Models\Plan;
use App\Models\Sale;
use App\Support\Decimal;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.app')]
class SaleForm extends Component
{
    public Plan $plan;

    public ?Sale $sale = null;

    public string $sold_on = '';

    public string $unit_price = '';

    public string $sold_quantity = '';

    public string $fees = '0';

    public string $reduce_target = '0';

    /** @var array{fingerprint: string, suggested_target: int, effective_target: ?int, snapshot: array<string, bool|int|string|null>}|null */
    #[Locked]
    public ?array $preview = null;

    public function mount(Plan $plan, ?Sale $sale = null): void
    {
        abort_unless((int) $plan->user_id === (int) auth()->id() && $plan->status === 'active', 404);
        $sale = $sale?->exists ? $sale : null;
        $plan->load(['latestInvestment', 'latestSale']);
        $latest = $plan->latestOperation();

        if ($sale !== null) {
            abort_unless($latest instanceof Sale && $latest->is($sale), 404);
            $this->unit_price = str_replace('.', ',', $sale->unit_price);
            $this->sold_quantity = (string) $sale->sold_quantity;
            $this->fees = str_replace('.', ',', Decimal::formatMoney((int) $sale->getRawOriginal('fees')));
            $this->reduce_target = $sale->reduce_target ? '1' : '0';
        } else {
            abort_if($plan->quantity() === 0 || $plan->firstSaleDate() > today()->toDateString(), 404);
        }

        $this->plan = $plan;
        $this->sale = $sale;
        $this->sold_on = $sale?->sold_on->toDateString() ?? today()->toDateString();
    }

    public function updated(string $property): void
    {
        if (array_key_exists($property, $this->input())) {
            $this->preview = null;
            $this->resetErrorBag();
        }
    }

    public function calculate(): void
    {
        $this->resetErrorBag();
        $this->preview = null;
        $this->preview = PreviewSale::run(auth()->user(), $this->plan, $this->input(), $this->sale);
        $this->dispatch('sale-preview-ready');
    }

    public function save(): void
    {
        if ($this->preview === null) {
            $this->addError('expected_fingerprint', 'Controlla l’anteprima prima di salvare.');

            return;
        }

        try {
            SaveSale::run(auth()->user(), $this->plan, $this->input(), $this->preview['fingerprint'], $this->sale);
        } catch (ValidationException $exception) {
            $this->preview = null;

            throw $exception;
        }

        session()->flash('status', $this->sale === null ? 'Vendita registrata.' : 'Vendita corretta.');
        $this->redirectRoute('plans.show', ['plan' => $this->plan]);
    }

    public function render(): View
    {
        return view('livewire.sale-form')->title($this->sale === null ? 'Registra vendita' : 'Correggi vendita');
    }

    /** @return array{sold_on: string, unit_price: string, sold_quantity: string, fees: string, reduce_target: string} */
    private function input(): array
    {
        return [
            'sold_on' => $this->sold_on,
            'unit_price' => str_replace(',', '.', trim($this->unit_price)),
            'sold_quantity' => trim($this->sold_quantity),
            'fees' => str_replace(',', '.', trim($this->fees)),
            'reduce_target' => $this->reduce_target,
        ];
    }
}
