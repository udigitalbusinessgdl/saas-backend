<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const DECAY_SECONDS = 60;

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            if (Auth::user()->isSuperAdmin()) {
                return redirect()->route('super-admin.dashboard');
            }

            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        $this->ensureNotRateLimited($request);

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            RateLimiter::hit($this->throttleKey($request), self::DECAY_SECONDS);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('admin.auth.failed')]);
        }

        RateLimiter::clear($this->throttleKey($request));

        $user = Auth::user();

        if ($user->isSuperAdmin()) {
            $user->recordLogin();
            $request->session()->regenerate();

            return redirect()->intended(route('super-admin.dashboard'));
        }

        $tenantUsers = $user->tenantUsers()->with('tenant')->get();

        if ($tenantUsers->isEmpty()) {
            $this->forceLogout($request);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Tu cuenta no está asociada a ningún tenant. Contacta a soporte.']);
        }

        if ($tenantUsers->count() > 1) {
            $this->forceLogout($request);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Configuración de cuenta inválida. Contacta a soporte.']);
        }

        $tenantUser = $tenantUsers->first();
        $tenant     = $tenantUser->tenant;

        if (! $tenant || ! $tenant->isActive()) {
            $this->forceLogout($request);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Tu tenant no está activo. Contacta a soporte.']);
        }

        $user->recordLogin();
        $request->session()->regenerate();
        $request->session()->put('tenant_id', $tenantUser->tenant_id);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    private function forceLogout(Request $request): void
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    private function ensureNotRateLimited(Request $request): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey($request), self::MAX_ATTEMPTS)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey($request));

        throw ValidationException::withMessages([
            'email' => "Demasiados intentos de login. Reintenta en {$seconds} segundos.",
        ]);
    }

    private function throttleKey(Request $request): string
    {
        return Str::lower((string) $request->input('email')).'|'.$request->ip();
    }
}
