<?php

namespace App\Livewire;

use App\Actions\CreateSuccessor;
use App\Actions\OpenPlan;
use App\Actions\PreviewPlan;
use App\Actions\PreviewSuccessor;
use App\Actions\UpdatePlanConfiguration;
use App\Models\Instrument;
use App\Models\Plan;
use App\Support\Decimal;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.app')]
class PlanForm extends Component
{
    public ?Plan $plan = null;

    #[Locked]
    public bool $successor = false;

    public string $instrument_id = '';

    public string $start_period = '';

    public string $monthly_increment = '';

    public string $opening_mode = 'zero';

    public string $opening_period = '';

    public string $opening_quantity = '';

    public string $opening_invested_amount = '';

    public string $opening_virtual_liquidity = '';

    #[Locked]
    public ?string $planFingerprint = null;

    /** @var array<string, int|string>|null */
    #[Locked]
    public ?array $summary = null;

    /** @var array<string, string>|null */
    #[Locked]
    public ?array $confirmedInput = null;

    public function mount(?Plan $plan = null, bool $successor = false): void
    {
        $this->start_period = now()->format('Y-m');

        if (! $plan?->exists) {
            $instrument = request()->integer('titolo');
            $this->instrument_id = $instrument > 0 ? (string) $instrument : '';

            return;
        }

        abort_unless((int) $plan->user_id === (int) auth()->id(), 404);
        abort_unless($successor ? ($plan->status === 'active' && ! $plan->successor()->exists()) : $plan->configurationEditable(), 404);

        $this->plan = $plan;
        $this->successor = $successor;
        $this->monthly_increment = Decimal::formatMoney((int) $plan->getRawOriginal('monthly_increment'));

        if (! $successor) {
            $this->planFingerprint = $plan->stateFingerprint();
            $this->instrument_id = (string) $plan->instrument_id;
            $this->start_period = $plan->start_period->format('Y-m');
            $this->opening_mode = $plan->opening_period === null ? 'zero' : 'existing';
            $this->opening_period = $plan->opening_period?->format('Y-m') ?? '';
            $this->opening_quantity = (string) $plan->opening_quantity;
            $this->opening_invested_amount = Decimal::formatMoney((int) $plan->getRawOriginal('opening_invested_amount'));
            $this->opening_virtual_liquidity = Decimal::formatMoney((int) $plan->getRawOriginal('opening_virtual_liquidity'));
        }
    }

    public function preview(): void
    {
        $this->resetErrorBag();
        $this->summary = null;
        $this->confirmedInput = null;
        $input = $this->input();

        $this->summary = $this->successor
            ? PreviewSuccessor::run(auth()->user(), $this->plan, $input)
            : PreviewPlan::run(auth()->user(), $input, $this->plan);

        $this->confirmedInput = $input;
        $this->dispatch('plan-summary');
    }

    public function changeDetails(): void
    {
        $this->summary = null;
        $this->confirmedInput = null;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        if ($this->summary === null || $this->confirmedInput !== $this->input()) {
            $this->addError('expected_fingerprint', 'Aggiorna il riepilogo prima di salvare.');

            return;
        }

        try {
            $plan = match (true) {
                $this->successor => CreateSuccessor::run(auth()->user(), $this->plan, $this->confirmedInput, $this->summary['fingerprint']),
                $this->plan !== null => UpdatePlanConfiguration::run(auth()->user(), $this->plan, $this->confirmedInput, $this->planFingerprint),
                default => OpenPlan::run(auth()->user(), $this->confirmedInput),
            };
        } catch (ValidationException $exception) {
            if ($exception->validator->errors()->has('expected_fingerprint')) {
                $this->changeDetails();

                if (! $this->successor) {
                    throw ValidationException::withMessages([
                        'expected_fingerprint' => 'La configurazione è cambiata. Ricarica il modulo per controllare i dati aggiornati.',
                    ]);
                }
            }

            throw $exception;
        }

        session()->flash('status', $this->plan !== null && ! $this->successor ? 'Configurazione aggiornata.' : 'PAC creato.');
        $this->redirectRoute('plans.show', ['plan' => $plan]);
    }

    public function render(): View
    {
        $title = match (true) {
            $this->successor => 'Prosegui il PAC',
            $this->plan !== null => 'Modifica configurazione',
            default => 'Nuovo PAC',
        };

        return view('livewire.plan-form', [
            'title' => $title,
            'instruments' => $this->successor ? collect() : Instrument::query()->orderBy('ticker')->get(['id', 'ticker', 'name']),
            'instrument' => $this->plan?->instrument,
        ])->title($title);
    }

    /** @return array<string, string> */
    private function input(): array
    {
        $input = [
            'start_period' => trim($this->start_period),
            'monthly_increment' => str_replace(',', '.', trim($this->monthly_increment)),
        ];

        if ($this->successor) {
            return $input;
        }

        return [
            ...$input,
            'instrument_id' => $this->instrument_id,
            'opening_mode' => $this->opening_mode,
            ...($this->opening_mode === 'existing' ? [
                'opening_period' => trim($this->opening_period),
                'opening_quantity' => trim($this->opening_quantity),
                'opening_invested_amount' => str_replace(',', '.', trim($this->opening_invested_amount)),
                'opening_virtual_liquidity' => str_replace(',', '.', trim($this->opening_virtual_liquidity)),
            ] : []),
        ];
    }
}
