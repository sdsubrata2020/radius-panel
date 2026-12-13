<?php

namespace App\Http\Controllers;

use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string'], // email or PPPoE username
            'password' => ['required', 'string'],
        ]);
        $login = trim($data['login']);
        $key = Str::lower($login).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->record($request, $login, false, 'throttled');

            return back()->withErrors(['login' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.'])->onlyInput('login');
        }

        $user = User::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->where('email', $login)->orWhere('username', $login))
            ->first();

        if ($user && Auth::attempt(['email' => $user->email, 'password' => $data['password'], 'is_active' => true], $request->boolean('remember'))) {
            RateLimiter::clear($key);
            $request->session()->regenerate();
            $this->record($request, $login, true, null);

            return redirect()->intended(route(Auth::user()->homeRoute()));
        }

        RateLimiter::hit($key, 60);
        $this->record($request, $login, false, 'invalid credentials');

        return back()->withErrors(['login' => 'These credentials do not match our records.'])->onlyInput('login');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function record(Request $request, string $login, bool $success, ?string $reason): void
    {
        LoginAttempt::query()->create(['username' => $login, 'ip' => $request->ip(), 'success' => $success, 'reason' => $reason]);
    }
}
