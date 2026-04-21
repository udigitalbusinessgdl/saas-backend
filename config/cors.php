<?php

/**
 * CORS para la API pública (/api/v1/*).
 * Configurar FRONTEND_URL en .env de producción con el dominio del sitio React.
 */
return [

    // Solo rutas de API pública necesitan CORS.
    // El admin Blade opera en el mismo dominio/subdominio y no requiere CORS.
    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'OPTIONS'],

    // En producción: dominio exacto del sitio React.
    // En desarrollo: '*' permite cualquier origen.
    'allowed_origins' => [env('FRONTEND_URL', '*')],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Content-Type', 'Accept', 'X-Requested-With'],

    'exposed_headers' => [],

    // Cache del preflight OPTIONS: 24 horas.
    'max_age' => 86400,

    // La API pública no maneja cookies ni sesiones — credentials = false.
    'supports_credentials' => false,

];
