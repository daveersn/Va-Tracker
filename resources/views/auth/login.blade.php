<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f3f5f9">
    <title>Accedi · VA Tracker</title>
    @vite('resources/css/app.css')
</head>
<body>
    <main class="grid min-h-dvh items-center px-4 py-10 sm:px-8">
        <div class="mx-auto w-full max-w-[27rem]">
            <x-ui.brand class="mb-6 text-rail" />
            <section class="panel panel-raised p-6 sm:p-9" aria-labelledby="login-title">
                <h1 id="login-title" class="page-title">Accedi</h1>
                <form method="post" action="{{ route('login.store') }}" class="mt-7 space-y-5">
                    @csrf
                    <x-ui.field name="email" label="Email" type="email" :value="old('email')" autocomplete="username" required />
                    <x-ui.field name="password" label="Password" type="password" autocomplete="current-password" required />
                    <label class="flex min-h-11 w-fit items-center gap-2.5 rounded-md text-sm font-medium text-muted">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="size-4 accent-brand">
                        Rimani connesso
                    </label>
                    <x-ui.button type="submit" class="w-full">Accedi <x-ui.icon name="arrow-right" class="size-4" /></x-ui.button>
                </form>
                @if ($canUseDevelopmentLogin)
                    <form method="post" action="{{ route('login.development') }}" class="mt-5 space-y-3 border-t border-line pt-5">
                        @csrf
                        @error('development_login')
                            <p role="alert" class="text-sm font-medium text-danger">{{ $message }}</p>
                        @enderror
                        <x-ui.button type="submit" variant="secondary" class="w-full">Accedi come admin</x-ui.button>
                    </form>
                @endif
            </section>
        </div>
    </main>
</body>
</html>
