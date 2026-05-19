<?php

/**
 * CORS para la API pública (/api/v1/*).
 * Configurar FRONTEND_URL en .env de producción con el dominio del sitio React.
 *
 * Si FRONTEND_URL está vacío o no definido, se usa '*' (cualquier origen) —
 * razonable para dev. En producción es bloqueante de deploy: forzar valor
 * explícito (ver docs/mvp1/deferred-decisions.md).
 */

$frontendUrl = env('FRONTEND_URL');
$allowedOrigins = filled($frontendUrl)
    ? array_map('trim', explode(',', $frontendUrl))
    : ['*'];

return [

    // Solo rutas de API pública necesitan CORS.
    // El admin Blade opera en el mismo dominio/subdominio y no requiere CORS.
    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'OPTIONS'],

    'allowed_origins' => $allowedOrigins,

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Content-Type', 'Accept', 'X-Requested-With', 'X-Tenant-Slug'],

    'exposed_headers' => [],

    // Cache del preflight OPTIONS: 24 horas.
    'max_age' => 86400,

    // La API pública no maneja cookies ni sesiones — credentials = false.
    'supports_credentials' => false,

];
