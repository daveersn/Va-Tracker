@props(['status', 'label' => null])

@php
    [$statusLabel, $style, $icon] = match ($status) {
        'pending' => ['Da registrare', 'bg-amber-soft text-amber-ink', 'clock'],
        'recorded' => ['Registrato', 'bg-progress-soft text-progress-ink', 'check'],
        'not_started' => ['Inizia più avanti', 'bg-canvas text-muted', 'calendar'],
        'closed' => ['Chiuso', 'bg-canvas text-muted', null],
        default => ['Mese già coperto', 'bg-canvas text-muted', 'calendar'],
    };
@endphp

<span {{ $attributes->class(['badge', $style]) }}>
    @if ($icon)<x-ui.icon :name="$icon" class="size-3.5" />@endif
    {{ $label ?? $statusLabel }}
</span>
