<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resuelve el tenant del request a partir del header X-Tenant-Slug, para
 * rutas /api/v1/*.
 *
 * Contratos de error:
 *   - Header ausente: 400 Bad Request
 *   - Slug no existe (o tenant soft-deleted): 404 Not Found
 *     (404 en lugar de 403 para no filtrar enumeración de tenants)
 *   - Tenant existe pero status != 'active': 503 Service Unavailable
 *
 * Documentación canónica: docs/mvp1/tenant-identification.md §2
 */
class IdentifyTenantFromHeader
{
    public function handle(Request $request, Closure $next): Response
    {
        $slug = $request->header('X-Tenant-Slug');

        if (! $slug) {
            return new JsonResponse(['message' => 'Missing X-Tenant-Slug header'], 400);
        }

        $tenant = Tenant::where('slug', $slug)->first();

        if (! $tenant) {
            return new JsonResponse(['message' => 'Tenant not found'], 404);
        }

        if (! $tenant->isActive()) {
            return new JsonResponse(['message' => 'Tenant is not active'], 503);
        }

        app()->instance('tenant', $tenant);

        return $next($request);
    }
}
