<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Garantiza que el usuario autenticado tiene un row en tenant_users para el
 * tenant activo del request.
 *
 * Super-admins pasan automáticamente (no se registran en tenant_users).
 *
 * Debe correr DESPUÉS de IdentifyTenantFromSession en el pipeline de /admin/*.
 */
class EnsureUserBelongsToTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->route('admin.login');
        }

        $user = Auth::user();

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        if (! app()->bound('tenant')) {
            // Caso anómalo: el middleware previo debió bindear o redirigir.
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Tu sesión no tiene tenant.']);
        }

        $tenant = app('tenant');

        $belongs = $user->tenantUsers()
            ->where('tenant_id', $tenant->id)
            ->exists();

        if (! $belongs) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')
                ->withErrors(['email' => 'No tienes acceso a este tenant.']);
        }

        return $next($request);
    }
}
