@props(['row', 'openingPeriod', 'isLatest' => false, 'canManage' => false, 'plan'])

@php
    $investment = $row['investment'];
    $month = \Illuminate\Support\Carbon::parse($row['period'].'-01')->locale('it')->translatedFormat('F Y');
@endphp

@if ($investment)
    <details>
        <summary class="fold grid min-h-14 grid-cols-[minmax(0,1fr)_auto_auto] items-center gap-3 px-4 py-3 hover:bg-canvas sm:px-6">
            <span class="font-semibold capitalize">{{ $month }}</span>
            <span class="text-right text-sm tabular-nums">
                @if ($investment->purchased_quantity === 0)
                    <span class="text-muted">Nessun acquisto</span>
                @else
                    <strong>{{ \App\Support\Decimal::formatEuro((int) $investment->getRawOriginal('purchased_amount')) }}</strong>
                    <span class="block text-xs text-muted">{{ $investment->purchased_quantity }} {{ $investment->purchased_quantity === 1 ? 'quota' : 'quote' }}</span>
                @endif
            </span>
            <x-ui.icon name="chevron" class="fold-icon size-4 text-brand" />
        </summary>
        <div class="border-t border-line bg-canvas px-4 py-4 sm:px-6">
            <dl class="grid grid-cols-2 gap-x-3 gap-y-4 text-sm sm:grid-cols-3">
                <div><dt class="text-muted">Prezzo per quota</dt><dd class="font-semibold break-words tabular-nums">{{ \App\Support\Decimal::formatUnitPriceForDisplay($investment->unit_price) }} €</dd></div>
                <div><dt class="text-muted">Data del prezzo</dt><dd class="font-semibold">{{ $investment->price_date->locale('it')->translatedFormat('j M Y') }}</dd></div>
                <div><dt class="text-muted">Obiettivo</dt><dd class="font-semibold break-words tabular-nums text-forecast-ink">{{ \App\Support\Decimal::formatEuro($row['target']) }}</dd></div>
                <div><dt class="text-muted">Valore prima dell’acquisto</dt><dd class="font-semibold break-words tabular-nums">{{ \App\Support\Decimal::formatEuro($row['actual']) }}</dd></div>
                <div><dt class="text-muted">Quote suggerite</dt><dd class="font-semibold tabular-nums">{{ $investment->proposed_quantity }}</dd></div>
                <div><dt class="text-muted">Quote dopo l’acquisto</dt><dd class="font-semibold tabular-nums">{{ $investment->quantity_after }}</dd></div>
            </dl>
            @if ($isLatest && $canManage)
                <div class="mt-5 flex flex-wrap gap-2">
                    <x-ui.button :href="route('investments.edit', ['plan' => $plan, 'investment' => $investment])" variant="secondary">Correggi registrazione</x-ui.button>
                    <x-ui.button variant="danger" wire:click="deleteInvestment" wire:confirm="Eliminare quest’ultima registrazione? La quotazione del titolo resterà invariata." wire:loading.attr="disabled" wire:target="deleteInvestment">Elimina registrazione</x-ui.button>
                </div>
            @endif
        </div>
    </details>
@else
    <div class="flex min-h-14 items-center justify-between gap-3 px-4 py-3 sm:px-6">
        <span class="font-semibold capitalize">{{ $month }}</span>
        <span class="text-right text-sm text-muted">{{ $row['period'] === $openingPeriod ? 'Saldo iniziale' : 'Non registrato' }}</span>
    </div>
@endif
