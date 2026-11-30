<div>
    <x-ui.page-heading :$title :subtitle="$instrument?->ticker" :back="route('instruments.index')" back-label="Tutti i titoli" />
    <form wire:submit="save" class="form-shell panel panel-pad space-y-5">
        <x-ui.form-errors />
        <x-ui.field name="ticker" label="Ticker" wire:model="ticker" autocomplete="off" autocapitalize="characters" maxlength="32" required />
        <x-ui.field name="name" label="Nome del titolo" wire:model="name" maxlength="255" required />

        @if ($instrument === null)
            <details class="border-t border-line pt-2" @if($errors->hasAny(['initial_price', 'initial_price_date'])) open @endif>
                <summary class="fold -mx-2 flex min-h-11 items-center gap-2 rounded-lg px-2 text-sm font-semibold text-brand">
                    Aggiungi una quotazione iniziale <x-ui.icon name="chevron" class="fold-icon size-4" />
                </summary>
                <div class="grid gap-4 py-2 sm:grid-cols-2">
                    <x-ui.field name="initial_price" label="Prezzo per quota in euro" wire:model="initial_price" inputmode="decimal" suffix="€" />
                    <x-ui.field name="initial_price_date" label="Data del prezzo" type="date" wire:model="initial_price_date" />
                </div>
            </details>
        @endif

        <div class="form-footer">
            <a href="{{ route('instruments.index') }}" class="text-link order-last justify-center sm:order-first">Annulla</a>
            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save">{{ $instrument ? 'Salva modifiche' : 'Aggiungi titolo' }}</x-ui.button>
        </div>
    </form>

    @if ($canDelete)
        <div class="form-shell mt-6 border-t border-line pt-5">
            <x-ui.button variant="danger" wire:click="delete" wire:confirm="Eliminare questo titolo dal catalogo?" wire:loading.attr="disabled" wire:target="delete">Elimina titolo</x-ui.button>
        </div>
    @endif
</div>
