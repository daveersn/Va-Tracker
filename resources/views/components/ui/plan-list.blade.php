@props(['positions'])

<ul class="panel divide-y divide-line overflow-clip" role="list">
    @foreach ($positions as $position)
        @php
            $item = $position['plan'];
            $status = $position['monthStatus'];
            $latestInvestment = $status === 'recorded' ? $item->latestInvestment : null;
            $statusLabel = match ($status) {
                'pending' => 'Mese da registrare',
                'recorded' => 'Mese registrato',
                default => null,
            };
        @endphp
        <li>
            <a href="{{ route('plans.show', ['plan' => $item]) }}"
                aria-labelledby="active-plan-{{ $item->id }}" aria-describedby="active-plan-status-{{ $item->id }}"
                class="panel-row-link grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3 px-4 py-4 sm:gap-4 sm:px-6">
                <div class="grid min-w-0 gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center sm:gap-5">
                    <div class="min-w-0 space-y-2">
                        <div id="active-plan-{{ $item->id }}">
                            <span class="block text-lg font-bold break-words">{{ $item->instrument->ticker }}</span>
                            <span class="block text-sm break-words text-muted">{{ $item->instrument->name }}</span>
                        </div>
                        <dl class="flex flex-wrap gap-x-5 gap-y-1 text-sm">
                            <div class="flex min-w-0 items-baseline gap-1.5">
                                <dt class="text-muted">Valore</dt>
                                <dd class="min-w-0 font-semibold break-words tabular-nums">{{ $position['marketValue'] === null ? 'Non disponibile' : \App\Support\Decimal::formatEuro($position['marketValue']) }}</dd>
                            </div>
                            @if ($position['target'] !== null)
                                <div class="flex min-w-0 items-baseline gap-1.5 text-forecast-ink">
                                    <dt>Obiettivo</dt>
                                    <dd class="min-w-0 font-semibold break-words tabular-nums">{{ \App\Support\Decimal::formatEuro($position['target']) }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>
                    <div id="active-plan-status-{{ $item->id }}" class="min-w-0 sm:text-right">
                        <x-ui.month-status :$status :label="$statusLabel" />
                        @if ($latestInvestment)
                            <p class="mt-1 text-sm text-muted">
                                <time datetime="{{ $latestInvestment->period->format('Y-m') }}" class="capitalize">{{ $latestInvestment->period->locale('it')->translatedFormat('F') }}</time>
                                <span aria-hidden="true">·</span>
                                @if ($latestInvestment->purchased_quantity > 0)
                                    <span class="font-semibold text-ink tabular-nums">{{ \App\Support\Decimal::formatEuro((int) $latestInvestment->getRawOriginal('purchased_amount')) }}</span>
                                @else
                                    Nessun acquisto
                                @endif
                            </p>
                        @endif
                    </div>
                </div>
                <x-ui.icon name="arrow-right" class="size-4 text-brand" />
            </a>
        </li>
    @endforeach
</ul>
