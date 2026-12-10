@props(['sale', 'plan', 'canManage' => false])

@php
    use App\Support\Decimal;
    $result = (int) $sale->getRawOriginal('realized_result');
@endphp

<details>
    <summary class="fold grid min-h-14 grid-cols-[minmax(0,1fr)_minmax(0,auto)_auto] items-center gap-3 px-4 py-3 sm:px-6">
        <span>
            <strong>Vendita</strong>
            <time class="block text-xs text-muted" datetime="{{ $sale->sold_on->toDateString() }}">{{ $sale->sold_on->locale('it')->translatedFormat('j M Y') }}</time>
        </span>
        <span class="break-words text-right text-sm tabular-nums">
            <strong>{{ Decimal::formatEuro((int) $sale->getRawOriginal('net_proceeds')) }}</strong>
            <span class="block text-xs text-muted">{{ $sale->sold_quantity }} {{ $sale->sold_quantity === 1 ? 'quota venduta' : 'quote vendute' }}</span>
        </span>
        <x-ui.icon name="chevron" class="fold-icon size-4 text-brand" />
    </summary>
    <div class="space-y-4 border-t border-line bg-surface px-4 py-4 sm:px-6">
        <dl class="grid grid-cols-2 gap-x-3 gap-y-4 text-sm sm:grid-cols-3">
            <div><dt class="text-muted">Prezzo per quota</dt><dd class="break-words font-semibold tabular-nums">{{ Decimal::formatUnitPriceForDisplay($sale->unit_price) }} €</dd></div>
            <div><dt class="text-muted">Commissioni</dt><dd class="break-words font-semibold tabular-nums">{{ Decimal::formatEuro((int) $sale->getRawOriginal('fees')) }}</dd></div>
            <div><dt class="text-muted">Ricavo dopo le commissioni</dt><dd class="break-words font-semibold tabular-nums">{{ Decimal::formatEuro((int) $sale->getRawOriginal('net_proceeds')) }}</dd></div>
            <div><dt class="text-muted">{{ $result < 0 ? 'Perdita stimata' : 'Guadagno stimato' }}</dt><dd class="break-words font-semibold tabular-nums">{{ Decimal::formatEuro(abs($result)) }}</dd></div>
            <div><dt class="text-muted">Costo delle quote vendute</dt><dd class="break-words font-semibold tabular-nums">{{ Decimal::formatEuro((int) $sale->getRawOriginal('sold_cost')) }}</dd></div>
            <div><dt class="text-muted">Quote rimaste</dt><dd class="font-semibold tabular-nums">{{ $sale->quantity_after }}</dd></div>
        </dl>
        <div class="space-y-1 rounded-lg bg-canvas p-3 text-sm">
            @if ($sale->target_effective_period)
                <p><strong>Obiettivo ridotto da {{ Decimal::formatEuro((int) $sale->getRawOriginal('target_before')) }} a {{ Decimal::formatEuro((int) $sale->getRawOriginal('target_after')) }}</strong></p>
                <p>Per {{ $sale->target_effective_period->locale('it')->translatedFormat('F Y') }}, l’obiettivo è {{ Decimal::formatEuro($sale->targetAtEffectivePeriod((int) $plan->getRawOriginal('monthly_increment'))) }}.</p>
                <p>Valore al prezzo di vendita delle quote rimaste: {{ Decimal::formatEuro((int) $sale->getRawOriginal('remaining_value')) }}.</p>
            @else
                <p><strong>Obiettivo mantenuto.</strong> Base di calcolo: {{ Decimal::formatEuro((int) $sale->getRawOriginal('target_before')) }}.</p>
                @if ($sale->reduce_target)
                    <p>Il calcolo non proponeva una riduzione.</p>
                @endif
            @endif
        </div>
        @if ($canManage)
            <div class="flex flex-wrap gap-2">
                <x-ui.button :href="route('sales.edit', ['plan' => $plan, 'sale' => $sale])" variant="secondary">Correggi vendita</x-ui.button>
                <x-ui.button variant="danger" wire:click="deleteSale" wire:confirm="Eliminare questa vendita? Quote, costo e obiettivo torneranno ai valori precedenti." wire:loading.attr="disabled" wire:target="deleteSale">Elimina vendita</x-ui.button>
            </div>
        @endif
    </div>
</details>
