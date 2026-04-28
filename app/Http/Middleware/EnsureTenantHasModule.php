<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Bloquea acceso a rutas cuyo módulo no está habilitado para el tenant.
 *
 * Uso: `->middleware('module:orders')`. El parámetro es el slug del módulo
 * en config/modules.php.
 *
 * Devuelve 404 — NO 403 — para no leakear la existencia del módulo a
 * tenants no autorizados (p.ej. un tenant que se cancela y luego intenta
 * adivinar qué tenían los demás).
 *
 * Asume que un middleware upstream (`tenant.session` para admin,
 * `tenant.header` para API) ya bindeó el tenant en `app('tenant')`. Si no
 * hay tenant en contexto, deja pasar — no es trabajo de este middleware
 * resolver tenant, solo gatear módulos.
 */
class EnsureTenantHasModule
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $tenant = app()->bound('tenant') ? app('tenant') : null;

        if (! $tenant) {
            return $next($request);
        }

        if ($tenant->hasModule($module)) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return new JsonResponse(['message' => 'Not found'], 404);
        }

        throw new NotFoundHttpException();
    }
}
