@props(['positions'])

<div class="panel divide-y divide-line">
    @foreach ($positions as $position)
        @php($item = $position['plan'])
        <article class="grid min-w-0 grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-3 px-4 py-4 sm:px-6">
            <div class="min-w-0">
                <a href="{{ route('plans.show', ['plan' => $item]) }}" class="inline-flex min-h-11 max-w-full items-center rounded-sm text-lg font-bold text-ink hover:text-brand hover:underline">
                    <span class="break-all">{{ $item->instrument->ticker }}</span>
                </a>
                <p class="text-sm text-muted">{{ $item->instrument->name }}</p>
            </div>
            <x-ui.month-status :status="$position['monthStatus']" class="justify-self-end text-right" />
            <dl class="flex min-w-0 flex-wrap gap-x-5 gap-y-1 text-sm sm:col-start-1">
                <div class="flex items-baseline gap-1.5">
                    <dt class="text-muted">Valore</dt>
                    <dd class="font-semibold tabular-nums">{{ $position['marketValue'] === null ? 'Non disponibile' : \App\Support\Decimal::formatEuro($position['marketValue']) }}</dd>
                </div>
                @if ($position['target'] !== null)
                    <div class="flex items-baseline gap-1.5 text-forecast-ink">
                        <dt>Obiettivo</dt>
                        <dd class="font-semibold tabular-nums">{{ \App\Support\Decimal::formatEuro($position['target']) }}</dd>
                    </div>
                @endif
            </dl>
            @if ($position['canRecord'])
                <x-ui.button :href="route('investments.create', ['plan' => $item])" variant="secondary" class="col-span-2 w-full sm:col-span-1 sm:w-auto" :aria-label="'Calcola questo mese per '.$item->instrument->ticker">
                    Calcola <x-ui.icon name="arrow-right" class="size-4" />
                </x-ui.button>
            @endif
        </article>
    @endforeach
</div>
