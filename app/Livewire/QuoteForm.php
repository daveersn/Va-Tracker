<?php

namespace App\Livewire;

use App\Actions\UpdateQuote;
use App\Models\Instrument;
use App\Models\Plan;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.app')]
class QuoteForm extends Component
{
    public Instrument $instrument;

    public string $unit_price = '';

    public string $price_date = '';

    #[Locked]
    public string $fingerprint;

    #[Locked]
    public ?int $returnPlan = null;

    public function mount(Instrument $instrument): void
    {
        Gate::authorize('updateQuote', $instrument);

        $this->instrument = $instrument;
        $this->price_date = today()->toDateString();
        $this->fingerprint = UpdateQuote::fingerprint($instrument);
        $planId = request()->integer('pac');

        if ($planId > 0) {
            $this->returnPlan = Plan::query()->whereBelongsTo(auth()->user())
                ->where('instrument_id', $instrument->getKey())->whereKey($planId)->value('id');
        }
    }

    public function save(): void
    {
        try {
            UpdateQuote::run(auth()->user(), $this->instrument, [
                'unit_price' => str_replace(',', '.', trim($this->unit_price)),
                'price_date' => $this->price_date,
            ], $this->fingerprint);
        } catch (ValidationException $exception) {
            if ($exception->validator->errors()->has('expected_fingerprint')) {
                throw ValidationException::withMessages([
                    'expected_fingerprint' => 'La quotazione è cambiata. Ricarica il modulo per vedere l’ultimo prezzo.',
                ]);
            }

            throw $exception;
        }

        session()->flash('status', 'Quotazione aggiornata.');

        if ($this->returnPlan !== null) {
            $this->redirectRoute('plans.show', ['plan' => $this->returnPlan]);

            return;
        }

        $this->redirectRoute('instruments.index');
    }

    public function render(): View
    {
        return view('livewire.quote-form')->title('Aggiorna quotazione');
    }
}
