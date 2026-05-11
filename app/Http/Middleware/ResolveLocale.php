<?php

namespace App\Http\Middleware;

use App\Support\Locale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resuelve el locale de respuesta para la API pública.
 *
 * Aplica DESPUÉS de tenant.header (necesita tenant resuelto para validar
 * `supported_locales`). Sin tenant en el contexto, no toca el locale.
 *
 * Estrategia:
 *   1. `?lang=xx` (query param explícito).
 *   2. Header `Accept-Language` (toma el primer tag).
 *   3. Si nada, usa `tenant.default_locale`.
 *
 * En cualquier caso, valida que el locale pedido esté en
 * `tenant.supported_locales`. Si no, hace fallback al primario del tenant.
 *
 * Setea `app()->setLocale($locale)` para que `app()->getLocale()` y
 * `__()` lo usen, y los Resources que llamen `$model->translation()`
 * (sin arg) lo respeten.
 *
 * Side effect adicional: agrega header `Content-Language` a la response
 * para que clientes/CDN puedan cachear por idioma.
 */
class ResolveLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->bound('tenant')) {
            return $next($request);
        }

        $tenant   = app('tenant');
        $primary  = $tenant->default_locale ?: Locale::default();
        $allowed  = $tenant->supportedLocalesList();
        $resolved = $this->resolveRequested($request, $allowed) ?: $primary;

        // Defensa: si el locale pedido no está en allowed, cae al primario.
        if (! in_array($resolved, $allowed, true)) {
            $resolved = $primary;
        }

        app()->setLocale($resolved);

        $response = $next($request);
        $response->headers->set('Content-Language', $resolved);

        return $response;
    }

    /** @param  array<int, string>  $allowed */
    private function resolveRequested(Request $request, array $allowed): ?string
    {
        // 1) ?lang=xx explícito. Si vino pero es inválido para este tenant,
        //    NO seguimos al Accept-Language (la intención del cliente fue
        //    explícita y no la cumplimos — caemos al primario).
        $explicit = $request->query('lang');
        if (is_string($explicit) && $explicit !== '') {
            $explicit = strtolower(trim($explicit));

            return in_array($explicit, $allowed, true) ? $explicit : null;
        }

        // 2) Accept-Language (primer tag). Acepta `es-MX,en;q=0.8` → `es-MX`.
        $accept = $request->header('Accept-Language');
        if (is_string($accept) && $accept !== '') {
            $first = strtolower(trim(explode(',', $accept)[0]));
            // Normalizar `es-mx` → `es` si tenant solo tiene `es` (no la variante).
            $primary = explode('-', $first)[0];

            if (in_array($first, $allowed, true)) {
                return $first;
            }
            if (in_array($primary, $allowed, true)) {
                return $primary;
            }
        }

        return null;
    }
}
