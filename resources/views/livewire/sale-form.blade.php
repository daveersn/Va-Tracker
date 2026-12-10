@php
    use App\Support\Decimal;
    $returnUrl = route('plans.show', ['plan' => $plan]);
    $title = $sale ? 'Correggi vendita' : 'Registra vendita';
    $snapshot = $preview['snapshot'] ?? null;
@endphp

<div x-data="{ previewStale: false }" x-on:sale-preview-ready.window="previewStale = false; $nextTick(() => $refs.salePreview?.focus())">
    <x-ui.page-heading :$title :subtitle="$plan->instrument->ticker.' · '.$plan->instrument->name" :back="$returnUrl" :back-label="'Torna a '.$plan->instrument->ticker" />

    <form wire:submit="calculate" x-on:input="previewStale = true" x-on:change="previewStale = true" class="form-shell panel panel-pad space-y-5">
        <x-ui.form-errors />
        <div class="grid gap-4 sm:grid-cols-2">
            @if ($sale)
                <div>
                    <p class="form-label">Data di vendita</p>
                    <time datetime="{{ $sold_on }}" class="block py-2">{{ $sale->sold_on->locale('it')->translatedFormat('j F Y') }}</time>
                </div>
            @else
                <x-ui.field name="sold_on" label="Data di vendita" type="date" wire:model="sold_on" :min="$plan->firstSaleDate()" :max="today()->toDateString()" required />
            @endif
            <x-ui.field name="sold_quantity" label="Quote vendute" wire:model="sold_quantity" inputmode="numeric" required />
            <x-ui.field name="unit_price" label="Prezzo per quota" wire:model="unit_price" inputmode="decimal" suffix="€" required />
            <x-ui.field name="fees" label="Commissioni (facoltative)" wire:model="fees" inputmode="decimal" suffix="€" />
        </div>

        <x-ui.field name="reduce_target" label="Obiettivo del PAC" type="select" wire:model="reduce_target" hint="Puoi mantenere l’obiettivo del piano o avvicinarlo al valore delle quote rimaste.">
            <option value="0">Mantieni l’obiettivo</option>
            <option value="1">Riduci all’obiettivo più vicino</option>
        </x-ui.field>

        <div aria-live="polite">
            @if ($snapshot)
                <section x-show="!previewStale" class="space-y-4 border-t border-line pt-5" aria-labelledby="sale-preview">
                    <h2 id="sale-preview" x-ref="salePreview" tabindex="-1" class="section-title">Anteprima della vendita</h2>
                    <dl class="grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-muted">Ricavo dopo le commissioni</dt>
                            <dd class="mt-1 break-words text-xl font-semibold tabular-nums">{{ Decimal::formatEuro($snapshot['net_proceeds']) }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted">{{ $snapshot['realized_result'] < 0 ? 'Perdita stimata' : 'Guadagno stimato' }}</dt>
                            <dd class="mt-1 break-words text-xl font-semibold tabular-nums">{{ Decimal::formatEuro(abs($snapshot['realized_result'])) }}</dd>
                        </div>
                        <div><dt class="text-muted">Quote rimaste</dt><dd class="mt-1 font-semibold tabular-nums">{{ $snapshot['quantity_after'] }}</dd></div>
                        <div><dt class="text-muted">Valore al prezzo di vendita</dt><dd class="mt-1 break-words font-semibold tabular-nums">{{ Decimal::formatEuro($snapshot['remaining_value']) }}</dd></div>
                    </dl>
                    <p class="text-sm text-muted">Il risultato usa il costo medio delle quote e include le commissioni inserite. Le imposte sono escluse.</p>
                    <div class="space-y-1 rounded-lg bg-canvas px-4 py-3 text-sm">
                        @if ($snapshot['target_effective_period'])
                            <p><strong>Obiettivo ridotto da {{ Decimal::formatEuro($snapshot['target_before']) }} a {{ Decimal::formatEuro($snapshot['target_after']) }}</strong></p>
                            <p>Per {{ \Carbon\CarbonImmutable::parse($snapshot['target_effective_period'])->locale('it')->translatedFormat('F Y') }}, l’obiettivo è {{ Decimal::formatEuro($preview['effective_target']) }}.</p>
                        @else
                            <p><strong>Obiettivo mantenuto.</strong> Base di calcolo: {{ Decimal::formatEuro($snapshot['target_before']) }}.</p>
                            @if ($preview['suggested_target'] < $snapshot['target_before'])
                                <p>Con la riduzione passerebbe a {{ Decimal::formatEuro($preview['suggested_target']) }}.</p>
                            @endif
                        @endif
                    </div>
                </section>
            @endif
        </div>

        <div class="form-footer">
            <a href="{{ $returnUrl }}" class="text-link order-last justify-center sm:order-first">Annulla</a>
            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="calculate,save" :x-show="$snapshot ? 'previewStale' : 'true'">
                <span wire:loading.remove wire:target="calculate">Calcola anteprima</span>
                <span wire:loading wire:target="calculate">Calcolo in corso</span>
            </x-ui.button>
            @if ($snapshot)
                <x-ui.button wire:click="save" x-show="!previewStale" wire:loading.attr="disabled" wire:target="calculate,save">
                    <span wire:loading.remove wire:target="save">Salva vendita</span>
                    <span wire:loading wire:target="save">Salvataggio in corso</span>
                </x-ui.button>
            @endif
        </div>
    </form>
</div>
