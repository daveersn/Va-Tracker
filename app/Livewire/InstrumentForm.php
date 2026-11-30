<?php

namespace App\Livewire;

use App\Actions\DeleteInstrument;
use App\Actions\SaveInstrument;
use App\Models\Instrument;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class InstrumentForm extends Component
{
    public ?Instrument $instrument = null;

    public string $ticker = '';

    public string $name = '';

    public string $initial_price = '';

    public string $initial_price_date = '';

    public function mount(?Instrument $instrument = null): void
    {
        if ($instrument?->exists) {
            Gate::authorize('update', $instrument);

            $this->instrument = $instrument;
            $this->ticker = $instrument->ticker;
            $this->name = $instrument->name;

            return;
        }

        Gate::authorize('create', Instrument::class);
    }

    public function save(): void
    {
        $input = ['ticker' => $this->ticker, 'name' => trim($this->name)];

        if ($this->instrument === null) {
            $price = str_replace(',', '.', trim($this->initial_price));
            $input += [
                'initial_price' => $price === '' ? null : $price,
                'initial_price_date' => $this->initial_price_date ?: null,
            ];
        }

        SaveInstrument::run(auth()->user(), $input, $this->instrument);

        session()->flash('status', $this->instrument === null ? 'Titolo aggiunto.' : 'Titolo aggiornato.');
        $this->redirectRoute('instruments.index');
    }

    public function delete(): void
    {
        abort_if($this->instrument === null, 404);
        DeleteInstrument::run(auth()->user(), $this->instrument);

        session()->flash('status', 'Titolo eliminato.');
        $this->redirectRoute('instruments.index');
    }

    public function render(): View
    {
        $title = $this->instrument === null ? 'Nuovo titolo' : 'Modifica titolo';

        return view('livewire.instrument-form', [
            'title' => $title,
            'canDelete' => $this->instrument !== null
                && Gate::allows('delete', $this->instrument)
                && ! $this->instrument->plans()->exists(),
        ])->title($title);
    }
}
