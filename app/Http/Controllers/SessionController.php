<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function create(Request $request): View
    {
        return view('auth.login', ['canUseDevelopmentLogin' => $this->canUseDevelopmentLogin($request)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:4096'],
        ], [
            'email.required' => 'Inserisci il tuo indirizzo email.',
            'email.email' => 'Inserisci un indirizzo email valido.',
            'password.required' => 'Inserisci la password.',
        ]);

        $key = 'login:'.Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Troppi tentativi. Riprova tra '.RateLimiter::availableIn($key).' secondi.',
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['email' => 'Email o password non corretta.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function storeDevelopment(Request $request): RedirectResponse
    {
        abort_unless($this->canUseDevelopmentLogin($request), 404);

        $user = User::query()->where('email', config('auth.development_admin_email'))->first();

        if ($user === null) {
            return redirect()->route('login')->withErrors([
                'development_login' => 'L’account di sviluppo non è disponibile. Accedi con email e password.',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function canUseDevelopmentLogin(Request $request): bool
    {
        $loopbackAddresses = ['127.0.0.1', '::1'];

        return ! app()->isProduction()
            && in_array($request->getHost(), ['localhost', '127.0.0.1', '[::1]', 'va-tracker.test'], true)
            && in_array($request->server('REMOTE_ADDR'), $loopbackAddresses, true)
            && in_array($request->ip(), $loopbackAddresses, true);
    }
}
