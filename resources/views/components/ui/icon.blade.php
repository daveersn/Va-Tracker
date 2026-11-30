@props(['name'])

<svg {{ $attributes->class(['size-5 shrink-0', 'action-arrow' => $name === 'arrow-right']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('brand')
            <path d="M4 6l5 12 4-8 2 4 5-8M16 6h4v4" />
            @break
        @case('overview')
            <rect x="3.5" y="3.5" width="7" height="7" rx="1.2" /><rect x="13.5" y="3.5" width="7" height="7" rx="1.2" />
            <rect x="3.5" y="13.5" width="7" height="7" rx="1.2" /><rect x="13.5" y="13.5" width="7" height="7" rx="1.2" />
            @break
        @case('plans')
            <rect x="3.5" y="9" width="17" height="11" rx="2" /><path d="M6 9V7a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2M8 14h8" />
            @break
        @case('instruments')
            <path d="M4 4h7l9 9a1.7 1.7 0 0 1 0 2.4l-4.6 4.6a1.7 1.7 0 0 1-2.4 0l-9-9V4Z" /><path d="M8 8h.01" stroke-width="2.5" />
            @break
        @case('logout')
            <path d="M12 5H5v14h7m3-11 4 4-4 4m-6-4h10" />
            @break
        @case('arrow-right')
            <path d="M4.5 12h14m-5-5 5 5-5 5" />
            @break
        @case('arrow-left')
            <path d="M19.5 12h-14m5-5-5 5 5 5" />
            @break
        @case('chevron')
            <path d="m6 9 6 6 6-6" />
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14" />
            @break
        @case('check')
            <path d="m5 12 4 4L19 6" />
            @break
        @case('clock')
            <circle cx="12" cy="12" r="8.5" /><path d="M12 7.5V12l2.7 1.6" />
            @break
        @case('calendar')
            <rect x="4" y="5.5" width="16" height="15" rx="2" /><path d="M8 3.5v4m8-4v4m-12 3h16" />
            @break
    @endswitch
</svg>
