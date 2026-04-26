<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resuelve el tenant del request a partir de la sesión, para rutas /admin/*.
 *
 * Lógica:
 *   - Si no hay user autenticado: pasa (las rutas de auth lo manejan).
 *   - Si user es super-admin:
 *       Si hay session('impersonating_tenant_id'), bindea ese tenant.
 *       Si no, no bindea — el super-admin opera cross-tenant.
 *   - Si user es regular:
 *       Lee session('tenant_id'). Bindea ese tenant.
 *       Si tenant no existe o no está activo, logout + login.
 *
 * El tenant queda en app()->instance('tenant', $tenant) para uso del scope
 * global y del helper tenant().
 */
class IdentifyTenantFromSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $user = Auth::user();

        if ($user->isSuperAdmin()) {
            $tenantId = session('impersonating_tenant_id');

            if (! $tenantId) {
                // Super-admin sin impersonación no opera en /admin/*. Va al
                // dashboard super-admin (no a tenants directamente).
                return redirect()->route('super-admin.dashboard');
            }

            $tenant = Tenant::find($tenantId);

            if (! $tenant || ! $tenant->isActive()) {
                session()->forget('impersonating_tenant_id');

                return redirect()->route('super-admin.tenants.index')
                    ->with('error', 'El tenant impersonado ya no está disponible.');
            }
        } else {
            $tenantId = session('tenant_id');

            if (! $tenantId) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('admin.login')
                    ->withErrors(['email' => 'Tu sesión no tiene tenant asociado. Vuelve a iniciar sesión.']);
            }

            $tenant = Tenant::find($tenantId);

            if (! $tenant || ! $tenant->isActive()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('admin.login')
                    ->withErrors(['email' => 'Tu tenant no está activo. Contacta a soporte.']);
            }
        }

        app()->instance('tenant', $tenant);

        return $next($request);
    }
}
