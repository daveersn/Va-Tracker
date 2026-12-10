<x-layouts.app title="Panoramica">
    @php
        $month = \Illuminate\Support\Carbon::parse($period)->locale('it')->translatedFormat('F Y');
        $pending = count(array_filter($positions, fn ($position) => $position['canRecord']));
    @endphp

    <x-ui.page-heading title="Panoramica">
        <x-ui.button :href="route('plans.create')"><x-ui.icon name="plus" class="size-4" /> Nuovo PAC</x-ui.button>
    </x-ui.page-heading>

    @if ($positions === [])
        <section class="panel panel-pad space-y-3">
            <h2 class="section-title">Nessun PAC attivo</h2>
            <p class="text-muted">Crea un PAC per calcolare e registrare il tuo primo mese.</p>
            @if ($hasClosedPlans)
                <a href="{{ route('plans.index') }}#piani-chiusi" class="text-link">Vedi i PAC chiusi <x-ui.icon name="arrow-right" class="size-4" /></a>
            @endif
        </section>
    @else
        <div class="space-y-9 sm:space-y-11">
            <section aria-labelledby="month-title" class="section-space">
                <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 border-b border-line pb-3">
                    <h2 id="month-title" class="section-title capitalize">{{ $month }}</h2>
                    <p class="text-sm font-semibold {{ $pending > 0 ? 'text-amber-ink' : 'text-muted' }}">
                        {{ $pending === 0 ? 'Nessun PAC da registrare' : $pending.' PAC da registrare' }}
                    </p>
                </div>
                <x-ui.plan-list :positions="$positions" />
            </section>

            <section aria-labelledby="portfolio-title" class="panel panel-pad">
                <h2 id="portfolio-title" class="section-title">Riepilogo del portafoglio</h2>
                <dl class="mt-5 grid gap-4 divide-line sm:grid-cols-3 sm:gap-0 sm:divide-x">
                    <div class="min-w-0 sm:pr-4">
                        <dt class="text-sm font-medium text-muted">{{ $missingPrices ? 'Valore parziale' : 'Valore dei PAC attivi' }}</dt>
                        <dd class="metric mt-1 break-words">{{ \App\Support\Decimal::formatEuro($totalValue) }}</dd>
                    </div>
                    <div class="min-w-0 border-t border-line pt-4 sm:border-t-0 sm:px-4 sm:pt-0">
                        <dt class="text-sm font-medium text-muted">Costo delle quote possedute</dt>
                        <dd class="mt-1 text-xl font-semibold break-words tabular-nums">{{ \App\Support\Decimal::formatEuro($totalInvested) }}</dd>
                    </div>
                    <div class="min-w-0 border-t border-line pt-4 sm:border-t-0 sm:pl-4 sm:pt-0">
                        <dt class="text-sm font-medium text-muted">Liquidità virtuale</dt>
                        <dd class="mt-1 text-xl font-semibold break-words tabular-nums">{{ \App\Support\Decimal::formatEuro($totalVirtualLiquidity) }}</dd>
                    </div>
                </dl>
                @if ($missingPrices)
                    <p class="mt-4 text-sm text-muted">Valore non disponibile per {{ $missingPrices }} PAC senza quotazione.</p>
                @endif
            </section>
        </div>
    @endif
</x-layouts.app>
