@php
    use App\Support\Decimal;
    $month = \Illuminate\Support\Carbon::parse($period)->locale('it');
    $monthStatus = match (true) {
        ! $active => 'closed',
        $latestInvestment?->period->toDateString() === $period => 'recorded',
        $canRecord => 'pending',
        $plan->start_period->toDateString() > $period => 'not_started',
        default => 'covered',
    };
    $firstSaleDate = $active && $plan->quantity() > 0 ? $plan->firstSaleDate() : null;
    $comparisonScale = $marketValue !== null && $target !== null ? max(1, $marketValue, $target) : null;
@endphp

<div>
    <x-ui.page-heading :title="$plan->instrument->ticker" :subtitle="$plan->instrument->name" :back="route('plans.index')" back-label="Tutti i PAC" />

    <div class="space-y-6 sm:space-y-8">
        <x-ui.form-errors />
        <section class="panel panel-pad flex flex-wrap items-center gap-3 sm:gap-4" aria-labelledby="current-month">
            <div class="min-w-0 flex-1">
                <h2 id="current-month" class="section-title">
                    @if ($active)
                        <time datetime="{{ $month->format('Y-m') }}" class="capitalize">{{ $month->translatedFormat('F Y') }}</time>
                    @else
                        PAC chiuso
                    @endif
                </h2>
                @if (!$active && $plan->closed_period)
                    <p class="mt-1 text-sm text-muted">Ultimo mese <time datetime="{{ $plan->closed_period->format('Y-m') }}">{{ $plan->closed_period->locale('it')->translatedFormat('F Y') }}</time></p>
                @endif
            </div>
            @if ($active)
                <x-ui.month-status :status="$monthStatus" class="text-right text-sm" />
            @endif
            @if ($canRecord)
                <x-ui.button :href="route('investments.create', ['plan' => $plan])" class="w-full sm:w-auto">Calcola questo mese <x-ui.icon name="arrow-right" class="size-4" /></x-ui.button>
            @elseif ($plan->successor)
                <x-ui.button :href="route('plans.show', ['plan' => $plan->successor])" variant="secondary" class="w-full sm:w-auto">Vai al PAC successivo <x-ui.icon name="arrow-right" class="size-4" /></x-ui.button>
            @endif
        </section>

        <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] xl:gap-5">
            <section class="panel panel-pad" aria-labelledby="position-title">
                <h2 id="position-title" class="section-title">{{ $active ? 'Posizione attuale' : 'Posizione alla chiusura' }}</h2>
                <dl class="mt-5 grid gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,auto)] sm:items-end">
                    <div class="min-w-0">
                        <dt class="text-sm text-muted">Valore delle quote</dt>
                        <dd class="metric mt-1 break-words">{{ $marketValue === null ? 'Non disponibile' : Decimal::formatEuro($marketValue) }}</dd>
                    </div>
                    @if ($target !== null)
                        <div class="min-w-0 w-fit max-w-full rounded-lg border border-progress-line bg-progress-soft px-3 py-2 text-progress-ink sm:text-right">
                            <dt class="text-sm font-medium">{{ $active ? 'Obiettivo del mese' : 'Obiettivo alla chiusura' }}</dt>
                            <dd class="mt-1 text-xl font-semibold break-words tabular-nums">{{ Decimal::formatEuro($target) }}</dd>
                        </div>
                    @endif
                </dl>
                @if ($comparisonScale)
                    <div class="relative my-5 h-2.5 rounded-full bg-progress-soft" aria-hidden="true">
                        <div class="h-2.5 rounded-full bg-progress-fill" style="width: {{ $marketValue / $comparisonScale * 100 }}%"></div>
                        <div class="absolute top-[-3px] h-4 w-1.5 -translate-x-1/2 border-x-2 border-surface bg-progress-ink" style="left: {{ $target / $comparisonScale * 100 }}%"></div>
                    </div>
                @endif
                <dl class="mt-5 grid grid-cols-2 gap-4 border-t border-line pt-4 text-sm sm:grid-cols-3">
                    <div class="flex min-w-0 flex-col justify-between gap-1">
                        <dt class="text-muted">Costo delle quote rimaste</dt>
                        <dd class="text-base font-semibold break-words tabular-nums">{{ Decimal::formatEuro($plan->investedAmount()) }}</dd>
                    </div>
                    <div class="flex min-w-0 flex-col justify-between gap-1">
                        <dt class="text-muted">Aumento obiettivo</dt>
                        <dd class="text-base font-semibold break-words tabular-nums">+{{ Decimal::formatEuro((int) $plan->getRawOriginal('monthly_increment')) }} <span class="text-sm font-normal text-muted">/mese</span></dd>
                    </div>
                    <div class="flex min-w-0 flex-col justify-between gap-1">
                        <dt class="text-muted">Quote possedute</dt>
                        <dd class="text-base font-semibold break-words tabular-nums">{{ $plan->quantity() }}</dd>
                    </div>
                </dl>
                @if ($firstSaleDate !== null)
                    <div class="mt-4 border-t border-line pt-3">
                        @if ($firstSaleDate <= today()->toDateString())
                            <a href="{{ route('sales.create', ['plan' => $plan]) }}" class="text-link">Registra vendita <x-ui.icon name="arrow-right" class="size-4" /></a>
                        @else
                            <p class="text-sm text-muted">Puoi registrare una vendita dal {{ \Carbon\CarbonImmutable::parse($firstSaleDate)->locale('it')->translatedFormat('j F Y') }}.</p>
                        @endif
                    </div>
                @endif
            </section>

            <section class="panel panel-pad" aria-labelledby="quote-title">
                <h2 id="quote-title" class="section-title">{{ $usesSalePrice ? 'Prezzo dell’ultima vendita' : ($active ? 'Ultima quotazione' : 'Ultima quotazione registrata') }}</h2>
                @if ($quote !== null)
                    <p class="mt-4 flex flex-wrap items-baseline gap-x-2">
                        <strong class="text-2xl font-semibold break-words tabular-nums">{{ Decimal::formatUnitPriceForDisplay($quote) }} €</strong>
                        <span class="text-sm text-muted">per quota</span>
                    </p>
                    @if ($quoteDate)
                        <time class="mt-1 block text-sm text-muted" datetime="{{ $quoteDate->toDateString() }}">{{ $quoteDate->locale('it')->translatedFormat('j F Y') }}</time>
                    @endif
                @else
                    <p class="mt-4 text-sm text-muted">Quotazione non disponibile.</p>
                @endif
                @if ($active)
                    <a href="{{ route('quotes.edit', ['instrument' => $plan->instrument, 'pac' => $plan->id]) }}" class="text-link mt-2">
                        Aggiorna quotazione <x-ui.icon name="arrow-right" class="size-4" />
                    </a>
                @endif
            </section>
        </div>

        <section class="section-space" aria-labelledby="history-title">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 id="history-title" class="section-title">Storico mensile</h2>
                @if ($active && ! $canRecord)
                    <a href="{{ route('investments.create', ['plan' => $plan]) }}" class="text-link">Registra un altro mese</a>
                @endif
            </div>
            @if ($historyRows === [])
                <p class="panel panel-pad text-muted">Lo storico comparirà con la prima registrazione.</p>
            @else
                <div class="panel divide-y divide-line overflow-clip">
                    @foreach (array_slice($historyRows, 0, 5) as $row)
                        @include('livewire.partials.plan-history-row', ['row' => $row])
                    @endforeach
                    @if (count($historyRows) > 5)
                        <details>
                            <summary class="fold flex min-h-12 items-center justify-between gap-3 px-4 py-2 text-sm font-semibold text-brand sm:px-6">
                                Mostra lo storico precedente <x-ui.icon name="chevron" class="fold-icon size-4" />
                            </summary>
                            <div class="divide-y divide-line border-t border-line">
                                @foreach (array_slice($historyRows, 5) as $row)
                                    @include('livewire.partials.plan-history-row', ['row' => $row])
                                @endforeach
                            </div>
                        </details>
                    @endif
                </div>
            @endif
            @if ($plan->previousPlan)
                <a href="{{ route('plans.show', ['plan' => $plan->previousPlan]) }}" class="text-link">
                    <x-ui.icon name="arrow-left" class="size-4" /> Vedi lo storico del PAC precedente
                </a>
            @endif
        </section>

        <details class="panel">
            <summary class="fold flex min-h-14 items-center justify-between gap-3 px-4 py-3 font-semibold sm:px-6">
                Informazioni e gestione del PAC <x-ui.icon name="chevron" class="fold-icon size-4 text-brand" />
            </summary>
            <div class="space-y-4 border-t border-line bg-surface p-4 sm:p-6">
                <dl class="grid grid-cols-2 gap-4 text-sm">
                    <div><dt class="text-muted">Inizio del PAC</dt><dd class="mt-1 font-semibold capitalize">{{ $plan->start_period->locale('it')->translatedFormat('F Y') }}</dd></div>
                    <div><dt class="text-muted">Liquidità virtuale</dt><dd class="mt-1 font-semibold tabular-nums">{{ Decimal::formatEuro($plan->virtualLiquidity()) }}</dd></div>
                </dl>
                <div class="flex flex-wrap gap-2">
                    @if ($canEdit)
                        <x-ui.button :href="route('plans.edit', ['plan' => $plan])" variant="secondary">Modifica configurazione</x-ui.button>
                    @endif
                    @if ($canContinue)
                        <x-ui.button :href="route('plans.successor', ['plan' => $plan])" variant="secondary">Prosegui con un nuovo PAC</x-ui.button>
                    @endif
                    @if ($canDelete)
                        <x-ui.button variant="danger" wire:click="deletePlan" wire:confirm="Eliminare questo PAC? L’operazione è definitiva." wire:loading.attr="disabled" wire:target="deletePlan">Elimina PAC</x-ui.button>
                    @endif
                </div>
            </div>
        </details>
    </div>
</div>
