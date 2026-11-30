@props(['href' => null, 'variant' => 'primary', 'type' => 'button'])

@php
    $classes = [
        'primary' => 'button-primary',
        'secondary' => 'button-secondary',
        'quiet' => 'button-quiet',
        'danger' => 'button-danger',
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class(['button', $classes[$variant]]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class(['button', $classes[$variant]]) }}>{{ $slot }}</button>
@endif
