<x-layouts.app title="PAC">
    <x-ui.page-heading title="PAC">
        <x-ui.button :href="route('plans.create')"><x-ui.icon name="plus" class="size-4" /> Nuovo PAC</x-ui.button>
    </x-ui.page-heading>

    <div class="space-y-9">
        <section class="section-space" aria-labelledby="active-title">
            <h2 id="active-title" class="section-title">PAC attivi</h2>
            @if ($positions === [])
                <p class="panel panel-pad text-muted">Non hai PAC attivi. Usa «Nuovo PAC» per crearne uno.</p>
            @else
                <x-ui.plan-list :positions="$positions" />
            @endif
        </section>
        @if ($closedPlans->isNotEmpty())
            <section id="piani-chiusi" class="section-space scroll-mt-5" aria-labelledby="closed-title">
                <h2 id="closed-title" class="section-title">PAC chiusi</h2>
                <ul class="panel divide-y divide-line overflow-clip" role="list">
                    @foreach ($closedPlans as $item)
                        <li>
                            <a href="{{ route('plans.show', ['plan' => $item]) }}" class="panel-row-link flex min-h-14 items-center justify-between gap-4 px-4 py-3 sm:px-6">
                                <span class="min-w-0">
                                    <span class="block font-semibold break-words">{{ $item->instrument->ticker }}</span>
                                    <span class="block text-sm text-muted">{{ $item->instrument->name }}</span>
                                </span>
                                <span class="flex items-center gap-2 text-right text-sm text-muted">
                                    <span class="capitalize">{{ $item->closed_period?->locale('it')->translatedFormat('M Y') }}</span>
                                    <x-ui.icon name="arrow-right" class="size-4 text-brand" />
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-layouts.app>
