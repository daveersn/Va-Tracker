@php
    use App\Support\Decimal;
    $isEditing = $investment !== null;
    $snapshot = $calculation['snapshot'] ?? null;
    $selectedMonth = $calculation ? \Illuminate\Support\Carbon::parse($calculation['period'])->locale('it')->translatedFormat('F Y') : null;
@endphp

<div x-data x-on:investment-result.window="$nextTick(() => $refs.result?.focus())" x-on:investment-price.window="$nextTick(() => $refs.price?.focus())">
    <x-ui.page-heading :title="$isEditing ? 'Correggi registrazione' : 'Registra il mese'" :subtitle="$instrument->ticker.' · '.$instrument->name" :back="route('plans.show', ['plan' => $plan])" :back-label="'Torna a '.$instrument->ticker" class="max-sm:mb-4" />

    <div class="mb-4 flex min-h-11 flex-wrap items-center justify-between gap-x-3 sm:mb-7">
        <ol role="list" aria-label="Passaggi della registrazione" class="flex items-center gap-2 sm:gap-3">
            <li @if(!$showResult) aria-current="step" @endif class="flex items-center gap-1.5 text-sm font-semibold after:ml-1 after:h-px after:w-4 after:bg-field/70 sm:gap-2 sm:after:w-8 {{ $showResult ? 'text-brand' : 'text-ink' }}">
                <span class="grid size-7 shrink-0 place-items-center rounded-full sm:size-8 {{ $showResult ? 'bg-brand-soft text-brand' : 'bg-brand text-white' }}">
                    @if ($showResult)<x-ui.icon name="check" class="size-4" />@else 1 @endif
                </span>
                <span>Prezzo</span>
            </li>
            <li @if($showResult) aria-current="step" @endif class="flex items-center gap-1.5 text-sm font-semibold sm:gap-2 {{ $showResult ? 'text-ink' : 'text-muted' }}">
                <span class="grid size-7 shrink-0 place-items-center rounded-full sm:size-8 {{ $showResult ? 'bg-brand text-white' : 'border border-field' }}">2</span>
                <span>Acquisto</span>
            </li>
        </ol>
        @if ($showResult)
            <x-ui.button variant="quiet" class="px-2.5" wire:click="changePrice" wire:loading.attr="disabled">Modifica prezzo</x-ui.button>
        @endif
    </div>

    @if (! $showResult)
        <form wire:key="investment-price" wire:submit="calculate" class="form-shell panel panel-pad space-y-5" aria-label="Dati del prezzo">
            <x-ui.form-errors />
            <x-ui.field name="unit_price" label="Prezzo per quota in euro" wire:model="unit_price" inputmode="decimal" suffix="€" x-ref="price" required />
            @unless ($isEditing)
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field name="period" label="Mese da registrare" type="month" wire:model="period" :min="$minimumPeriod" placeholder="AAAA-MM" required />
                    <x-ui.field name="price_date" label="Data del prezzo" type="date" wire:model="price_date" required />
                </div>
            @else
                <dl class="grid grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-muted">Mese</dt><dd class="font-semibold capitalize">{{ $investment->period->locale('it')->translatedFormat('F Y') }}</dd></div>
                    <div><dt class="text-muted">Data del prezzo</dt><dd class="font-semibold">{{ $investment->price_date->locale('it')->translatedFormat('j F Y') }}</dd></div>
                </dl>
            @endunless
            <div class="form-footer sm:justify-end">
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="calculate">
                    <span wire:loading.remove wire:target="calculate">Calcola</span>
                    <span wire:loading wire:target="calculate">Calcolo in corso…</span>
                    <x-ui.icon name="arrow-right" class="size-4" />
                </x-ui.button>
            </div>
        </form>
    @else
        <div wire:key="investment-purchase">
            <div class="grid items-start gap-4 xl:grid-cols-2 xl:gap-5">
                <section class="panel result-reveal border-forecast-line bg-forecast-soft p-4 sm:p-7" aria-labelledby="suggestion">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 id="suggestion" tabindex="-1" x-ref="result" class="section-title">Calcolo del mese</h2>
                        @if ($selectedMonth)<p class="text-sm font-medium text-forecast-ink capitalize">{{ $selectedMonth }}</p>@endif
                    </div>

                    @if ($snapshot)
                        <div class="mt-3 sm:mt-5">
                            @if ($snapshot['proposed_quantity'] === 0)
                                <p class="text-2xl leading-tight font-semibold tracking-tight">Nessun acquisto suggerito</p>
                            @else
                                <p class="metric">{{ $snapshot['proposed_quantity'] }} {{ $snapshot['proposed_quantity'] === 1 ? 'quota suggerita' : 'quote suggerite' }}</p>
                                <p class="mt-1 text-sm text-forecast-ink"><strong class="tabular-nums">{{ Decimal::formatEuro($snapshot['proposed_amount']) }}</strong> di spesa stimata</p>
                            @endif
                        </div>

                        @if ($snapshot['range_status'] === 'above_increment' || $snapshot['rounding_exceeds_increment'])
                            <p class="mt-4 rounded-lg bg-amber-soft px-3 py-2.5 text-sm text-amber-ink">
                                {{ $snapshot['rounding_exceeds_increment'] ? 'L’arrotondamento alle quote intere porta la stima sopra l’incremento mensile.' : 'La spesa teorica supera l’incremento mensile.' }}
                            </p>
                        @elseif ($snapshot['range_status'] === 'virtual_liquidity')
                            <p class="mt-4 text-sm text-forecast-ink">Il valore delle quote supera l’obiettivo. La liquidità virtuale aumenta di {{ Decimal::formatEuro($snapshot['virtual_liquidity_increase']) }}.</p>
                        @endif

                        <details class="mt-3 border-t border-forecast-line pt-1 sm:mt-5">
                            <summary class="fold flex min-h-11 items-center justify-between gap-3 text-sm font-semibold text-forecast-ink">
                                Dettagli del calcolo <x-ui.icon name="chevron" class="fold-icon size-4" />
                            </summary>
                            <dl class="grid grid-cols-2 gap-4 pt-2 text-sm [&_dt]:text-forecast-ink">
                                <div><dt>Prezzo per quota</dt><dd class="font-semibold tabular-nums">{{ Decimal::formatUnitPriceForDisplay($calculation['unit_price']) }} €</dd></div>
                                <div><dt>Quote prima dell’acquisto</dt><dd class="font-semibold tabular-nums">{{ $snapshot['quantity_before'] }}</dd></div>
                                <div><dt>Valore prima dell’acquisto</dt><dd class="font-semibold break-words tabular-nums">{{ Decimal::formatEuro($snapshot['portfolio_value_before']) }}</dd></div>
                                <div><dt>Obiettivo del mese</dt><dd class="font-semibold break-words tabular-nums text-forecast-ink">{{ Decimal::formatEuro($snapshot['target_amount']) }}</dd></div>
                                <div><dt>Differenza dall’obiettivo</dt><dd class="font-semibold break-words tabular-nums">{{ Decimal::formatEuro($snapshot['theoretical_investment']) }}</dd></div>
                                <div><dt>Quote dopo l’acquisto</dt><dd class="font-semibold tabular-nums">{{ $snapshot['quantity_after'] }}</dd></div>
                                <div><dt>Capitale investito dopo</dt><dd class="font-semibold break-words tabular-nums">{{ Decimal::formatEuro($snapshot['invested_amount_after']) }}</dd></div>
                                <div><dt>Liquidità virtuale dopo</dt><dd class="font-semibold break-words tabular-nums">{{ Decimal::formatEuro($snapshot['virtual_liquidity_after']) }}</dd></div>
                            </dl>
                        </details>
                    @else
                        <p class="mt-4 text-sm text-forecast-ink">Aggiorna il riepilogo per vedere gli importi.</p>
                    @endif
                </section>

                <form wire:submit="save" class="panel panel-pad space-y-5">
                    <h2 class="section-title">Acquisto effettivo</h2>
                    <x-ui.form-errors />
                    <x-ui.field name="purchased_quantity" label="Quote acquistate" wire:model.live.debounce.250ms="purchased_quantity" inputmode="numeric" pattern="[0-9]*" hint="Inserisci 0 se non hai acquistato." required />
                    <div class="amount-well" aria-live="polite">
                        <p class="text-sm">Importo dell’acquisto</p>
                        @if ($snapshot)<p class="mt-1 text-2xl font-semibold break-words tabular-nums">{{ Decimal::formatEuro($snapshot['purchased_amount']) }}</p>@endif
                    </div>
                    <div class="form-footer sm:justify-end">
                        @if ($snapshot)
                            <x-ui.button type="submit" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="save">{{ $isEditing ? 'Salva correzione' : ($snapshot['purchased_quantity'] === 0 ? 'Registra senza acquisto' : 'Registra acquisto') }}</span>
                                <span wire:loading wire:target="save">Salvataggio…</span>
                            </x-ui.button>
                        @else
                            <x-ui.button wire:click="calculate" wire:loading.attr="disabled">Aggiorna riepilogo</x-ui.button>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
