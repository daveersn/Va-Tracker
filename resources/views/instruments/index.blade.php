<x-layouts.app title="Titoli">
    <x-ui.page-heading title="Titoli">
        @can('create', \App\Models\Instrument::class)
            <x-ui.button :href="route('instruments.create')"><x-ui.icon name="plus" class="size-4" /> Nuovo titolo</x-ui.button>
        @endcan
    </x-ui.page-heading>

    @if ($instruments->isEmpty())
        <section class="panel panel-pad space-y-2">
            <h2 class="section-title">Nessun titolo nel catalogo</h2>
            @can('create', \App\Models\Instrument::class)
                <p class="text-muted">Aggiungi un titolo per associarlo a un PAC.</p>
            @endcan
        </section>
    @else
        <div class="panel overflow-hidden">
            <div class="hidden grid-cols-[minmax(0,1fr)_minmax(9rem,.45fr)_minmax(0,auto)] gap-4 border-b border-line bg-canvas px-6 py-3 text-sm font-semibold text-muted lg:grid">
                <span>Titolo</span><span>Ultima quotazione</span><span class="sr-only">Azioni</span>
            </div>
            <ul class="divide-y divide-line" role="list">
                @foreach ($instruments as $item)
                    <li class="grid items-center gap-3 px-4 py-4 sm:px-6 lg:grid-cols-[minmax(0,1fr)_minmax(9rem,.45fr)_minmax(0,auto)] lg:gap-4">
                        <div class="min-w-0">
                            <p class="text-lg font-semibold break-words">{{ $item->ticker }}</p>
                            <p class="text-sm text-muted">{{ $item->name }}</p>
                        </div>
                        <div class="text-sm">
                            @if ($item->latest_price !== null)
                                <span class="font-semibold tabular-nums">{{ \App\Support\Decimal::formatUnitPriceForDisplay($item->latest_price) }} €</span>
                                <span class="text-muted lg:mt-0.5 lg:block">
                                    <span class="lg:sr-only">del</span>
                                    <time datetime="{{ $item->latest_price_date->toDateString() }}">{{ $item->latest_price_date->locale('it')->translatedFormat('j M Y') }}</time>
                                </span>
                            @else
                                <span class="text-muted">Nessuna quotazione</span>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-x-3">
                            @can('updateQuote', $item)
                                <x-ui.button :href="route('quotes.edit', ['instrument' => $item])" variant="secondary" :aria-label="'Aggiorna quotazione '.$item->ticker">Aggiorna quotazione</x-ui.button>
                            @endcan
                            @can('update', $item)
                                <a href="{{ route('instruments.edit', ['instrument' => $item]) }}" class="text-link" aria-label="Modifica titolo {{ $item->ticker }}">Modifica</a>
                            @endcan
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</x-layouts.app>
