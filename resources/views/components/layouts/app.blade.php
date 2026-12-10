@props(['title' => null])

<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#292e37">
    <title>{{ $title ? $title.' · VA Tracker' : 'VA Tracker' }}</title>
    @vite('resources/css/app.css')
    @livewireStyles
</head>
<body>
    <a href="#contenuto" class="sr-only z-50 rounded-md bg-white px-4 py-2 font-semibold text-brand focus:not-sr-only focus:fixed focus:top-2 focus:left-2">Vai al contenuto</a>
    <div class="app-shell">
        <aside class="app-rail">
            <x-ui.brand />
            <x-ui.logout class="lg:hidden" />
            @php
                $links = [
                    ['dashboard', ['dashboard'], 'overview', 'Panoramica'],
                    ['plans.index', ['plans.*', 'investments.*', 'sales.*'], 'plans', 'PAC'],
                    ['instruments.index', ['instruments.*', 'quotes.*'], 'instruments', 'Titoli'],
                ];
            @endphp
            <nav class="app-nav" aria-label="Navigazione principale">
                @foreach ($links as [$route, $patterns, $icon, $label])
                    <a class="nav-link" href="{{ route($route) }}" @if(request()->routeIs(...$patterns)) aria-current="page" @endif>
                        <x-ui.icon :name="$icon" class="max-sm:size-4" />
                        <span>{{ $label }}</span>
                    </a>
                @endforeach
            </nav>

            <footer class="mt-auto hidden border-t border-white/15 pt-3 lg:block">
                <x-ui.logout />
            </footer>
        </aside>

        <main id="contenuto" tabindex="-1" class="app-content">
            @if (session('status'))
                <div role="status" class="result-reveal mb-6 flex items-center gap-2 rounded-xl border border-line bg-surface px-4 py-3 text-sm font-semibold text-ink">
                    <x-ui.icon name="check" class="size-4" />
                    {{ session('status') }}
                </div>
            @endif
            {{ $slot }}
        </main>
    </div>
    @livewireScripts
</body>
</html>
