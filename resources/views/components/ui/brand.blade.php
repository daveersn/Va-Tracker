<a {{ $attributes->class('inline-flex min-h-11 w-fit items-center gap-2.5 rounded-md text-lg font-bold tracking-[-0.03em]') }} href="{{ auth()->check() ? route('dashboard') : route('login') }}">
    <span class="brand-mark"><x-ui.icon name="brand" class="size-5" /></span>
    <span>VA Tracker</span>
</a>
