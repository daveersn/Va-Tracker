@php
    use App\Support\Decimal;
    $editing = $plan !== null && ! $successor;
    $backUrl = $plan ? route('plans.show', ['plan' => $plan]) : route('plans.index');
@endphp

<div x-data x-on:plan-summary.window="$nextTick(() => $refs.summary?.focus())">
    <x-ui.page-heading :$title :subtitle="$instrument ? $instrument->ticker.' · '.$instrument->name : null" :back="$backUrl" :back-label="$instrument ? 'Torna a '.$instrument->ticker : 'Tutti i PAC'" />

    @if (! $successor && $instruments->isEmpty())
        <section class="form-shell panel panel-pad space-y-4">
            @can('create', \App\Models\Instrument::class)
                <h2 class="section-title">Aggiungi il titolo del PAC</h2>
                <p class="text-muted">Ti servirà per associare le quotazioni al piano.</p>
                <x-ui.button :href="route('instruments.create')"><x-ui.icon name="plus" class="size-4" /> Nuovo titolo</x-ui.button>
            @else
                <h2 class="section-title">Nessun titolo disponibile</h2>
                <p class="text-muted">Un amministratore deve aggiungere il titolo prima che tu possa aprire il PAC.</p>
            @endcan
        </section>
    @elseif ($summary === null)
        <form wire:submit="preview" class="form-shell panel panel-pad space-y-5">
            <h2 class="section-title">{{ $successor ? 'Nuovo obiettivo mensile' : 'Dati del PAC' }}</h2>
            @if ($successor)
                <p class="text-sm text-muted">Il nuovo PAC riparte dalle quote e dai saldi del piano attuale.</p>
            @endif
            <x-ui.form-errors />
            @if ($editing && $errors->has('expected_fingerprint'))
                <x-ui.button :href="route('plans.edit', ['plan' => $plan])" variant="secondary">Ricarica configurazione</x-ui.button>
            @endif
            @unless ($successor)
                <x-ui.field name="instrument_id" label="Titolo" type="select" wire:model="instrument_id" required>
                    <option value="">Scegli un titolo</option>
                    @foreach ($instruments as $item)
                        <option value="{{ $item->id }}">{{ $item->ticker }} · {{ $item->name }}</option>
                    @endforeach
                </x-ui.field>
            @endunless

            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field name="start_period" :label="$successor ? 'Primo mese del nuovo PAC' : 'Mese di inizio'" type="month" wire:model="start_period" placeholder="AAAA-MM" :max="$successor ? now()->format('Y-m') : null" required />
                <x-ui.field name="monthly_increment" label="Aumento dell’obiettivo al mese" wire:model="monthly_increment" inputmode="decimal" suffix="€" :readonly="$editing" required />
            </div>

            @unless ($successor)
                <fieldset class="border-t border-line pt-4">
                    <legend class="sr-only">Da dove parti?</legend>
                    <p aria-hidden="true" class="mb-2 text-sm font-semibold">Da dove parti?</p>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach (['zero' => 'Parto da zero', 'existing' => 'Ho già una posizione'] as $value => $label)
                            <label class="flex min-h-12 items-center gap-2 rounded-lg border border-field px-3 py-2.5 text-sm font-semibold has-checked:border-brand has-checked:bg-brand-soft">
                                <input type="radio" class="size-4 accent-brand" wire:model.live="opening_mode" name="opening_mode" value="{{ $value }}">
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <x-ui.form-errors :names="['opening_mode']" />
                </fieldset>
                @if ($opening_mode === 'existing')
                    <div wire:key="opening-balances" class="grid gap-4 sm:grid-cols-2">
                        <x-ui.field name="opening_period" label="Ultimo mese coperto" type="month" wire:model="opening_period" placeholder="AAAA-MM" required />
                        <x-ui.field name="opening_quantity" label="Quote già possedute" wire:model="opening_quantity" inputmode="numeric" required />
                        <x-ui.field name="opening_invested_amount" label="Costo delle quote possedute" wire:model="opening_invested_amount" inputmode="decimal" suffix="€" required />
                        <x-ui.field name="opening_virtual_liquidity" label="Liquidità virtuale iniziale" wire:model="opening_virtual_liquidity" inputmode="decimal" suffix="€" hint="Inserisci 0 se non ne hai già registrata." required />
                    </div>
                @endif
            @endunless
            <div class="form-footer">
                <a href="{{ $backUrl }}" class="text-link order-last justify-center sm:order-first">Annulla</a>
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="preview">Vedi riepilogo <x-ui.icon name="arrow-right" class="size-4" /></x-ui.button>
            </div>
        </form>
    @else
        <form wire:submit="save" class="form-shell panel panel-pad space-y-5">
            <h2 tabindex="-1" x-ref="summary" class="section-title outline-none">Controlla il PAC</h2>
            <x-ui.form-errors />
            <dl class="grid gap-4 rounded-xl bg-forecast-soft p-4 text-forecast-ink sm:grid-cols-2">
                <div>
                    <dt class="text-sm">Primo mese da registrare</dt>
                    <dd class="mt-1 text-lg font-semibold capitalize">{{ \Illuminate\Support\Carbon::parse($summary['first_period'] ?? $summary['start_period'])->locale('it')->translatedFormat('F Y') }}</dd>
                </div>
                <div><dt class="text-sm">Primo obiettivo</dt><dd class="mt-1 text-lg font-semibold break-words tabular-nums">{{ Decimal::formatEuro($summary['first_target_amount']) }}</dd></div>
            </dl>
            <dl class="grid grid-cols-2 gap-4 text-sm">
                <div><dt class="text-muted">Aumento dell’obiettivo al mese</dt><dd class="mt-1 font-semibold break-words tabular-nums">{{ Decimal::formatEuro($summary['monthly_increment']) }}</dd></div>
                @if (!$successor)
                    <div><dt class="text-muted">Titolo</dt><dd class="mt-1 font-semibold">{{ $instruments->firstWhere('id', $summary['instrument_id'])?->ticker }}</dd></div>
                @endif
                @if ($successor || $opening_mode === 'existing')
                    <div><dt class="text-muted">Quote iniziali</dt><dd class="mt-1 font-semibold tabular-nums">{{ $summary['opening_quantity'] }}</dd></div>
                    <div><dt class="text-muted">Capitale iniziale investito</dt><dd class="mt-1 font-semibold break-words tabular-nums">{{ Decimal::formatEuro($summary['opening_invested_amount']) }}</dd></div>
                    <div><dt class="text-muted">Liquidità virtuale iniziale</dt><dd class="mt-1 font-semibold break-words tabular-nums">{{ Decimal::formatEuro($summary['opening_virtual_liquidity']) }}</dd></div>
                @endif
            </dl>
            @if ($successor)
                <p class="rounded-lg bg-amber-soft px-4 py-3 text-sm text-amber-ink">Il PAC attuale si chiuderà a {{ \Illuminate\Support\Carbon::parse($summary['closed_period'])->locale('it')->translatedFormat('F Y') }}.</p>
            @endif
            <div class="form-footer">
                <x-ui.button variant="secondary" wire:click="changeDetails" wire:loading.attr="disabled">Modifica dati</x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled">{{ $editing ? 'Salva configurazione' : ($successor ? 'Conferma nuovo PAC' : 'Crea PAC') }}</x-ui.button>
            </div>
        </form>
    @endif
</div>
