@php
    $returnUrl = $returnPlan ? route('plans.show', ['plan' => $returnPlan]) : route('instruments.index');
@endphp

<div>
    <x-ui.page-heading title="Aggiorna quotazione" :subtitle="$instrument->ticker.' · '.$instrument->name" :back="$returnUrl" :back-label="$returnPlan ? 'Torna a '.$instrument->ticker : 'Tutti i titoli'" />
    <form wire:submit="save" class="form-shell panel panel-pad space-y-5">
        @if ($instrument->latest_price !== null)
            <div class="rounded-lg bg-canvas px-4 py-3">
                <p class="text-sm text-muted">Quotazione attuale</p>
                <p class="mt-1"><strong class="tabular-nums">{{ \App\Support\Decimal::formatUnitPriceForDisplay($instrument->latest_price) }} €</strong> <span class="text-sm text-muted">del {{ $instrument->latest_price_date?->locale('it')->translatedFormat('j F Y') }}</span></p>
            </div>
        @endif
        <x-ui.form-errors />
        @error('expected_fingerprint')
            <x-ui.button :href="route('quotes.edit', ['instrument' => $instrument, 'pac' => $returnPlan])" variant="secondary">Ricarica quotazione</x-ui.button>
        @enderror
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.field name="unit_price" label="Prezzo per quota in euro" wire:model="unit_price" inputmode="decimal" suffix="€" required />
            <x-ui.field name="price_date" label="Data del prezzo" type="date" wire:model="price_date" required />
        </div>

        @if ($instrument->latest_price !== null)
            <label class="flex min-h-11 w-fit items-center gap-2 rounded-md text-sm text-muted">
                <input type="checkbox" class="size-4 accent-brand" wire:model="correction">
                Sto correggendo una quotazione precedente
            </label>
        @endif

        <div class="form-footer">
            <a href="{{ $returnUrl }}" class="text-link order-last justify-center sm:order-first">Annulla</a>
            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save">Salva quotazione</x-ui.button>
        </div>
    </form>
</div>
