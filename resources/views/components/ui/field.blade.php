@props(['name', 'label', 'type' => 'text', 'hint' => null, 'suffix' => null, 'required' => false])

@php
    $error = $errors->first($name);
    $describedBy = trim(($hint ? $name.'-hint ' : '').($error ? $name.'-error' : ''));
@endphp

<div class="min-w-0">
    <label class="form-label mb-1.5" for="{{ $name }}">{{ $label }}</label>
    <div class="relative">
        @if ($type === 'select')
            <select id="{{ $name }}" name="{{ $name }}" @required($required) @if($error) aria-invalid="true" @endif @if($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes->class('field') }}>
                {{ $slot }}
            </select>
        @else
            <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @required($required) @if($error) aria-invalid="true" @endif @if($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes->class(['field', 'pr-10' => $suffix]) }}>
            @if ($suffix)<span class="pointer-events-none absolute inset-y-0 right-3.5 flex items-center text-sm font-semibold text-muted" aria-hidden="true">{{ $suffix }}</span>@endif
        @endif
    </div>
    @if ($hint)
        <p id="{{ $name }}-hint" class="mt-1.5 text-sm text-muted">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $name }}-error" role="alert" class="mt-1.5 text-sm font-semibold text-danger">{{ $error }}</p>
    @endif
</div>
