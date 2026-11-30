@props(['title', 'subtitle' => null, 'back' => null, 'backLabel' => null])

<header {{ $attributes->class('mb-7 sm:mb-9') }}>
    @if ($back)
        <a href="{{ $back }}" class="text-link -mt-1 mb-2">
            <x-ui.icon name="arrow-left" class="size-4" />
            {{ $backLabel }}
        </a>
    @endif
    <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-end sm:justify-between sm:gap-5">
        <div class="min-w-0">
            <h1 class="page-title break-words">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-2 max-w-[68ch] text-muted">{{ $subtitle }}</p>
            @endif
        </div>
        @if ($slot->isNotEmpty())
            <div class="flex w-full flex-wrap gap-2 sm:w-auto sm:shrink-0">{{ $slot }}</div>
        @endif
    </div>
</header>
