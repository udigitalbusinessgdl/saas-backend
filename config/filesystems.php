<?php

return [

    'default' => env('FILESYSTEM_DISK', 'local'),

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root'   => storage_path('app/private'),
            'serve'  => true,
            'throw'  => false,
            'report' => false,
        ],

        'public' => [
            'driver'     => 'local',
            'root'       => storage_path('app/public'),
            'url'        => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw'      => false,
            'report'     => false,
        ],

        // ── Cloudflare R2 ─────────────────────────────────────────────────
        // R2 implementa la API S3; solo hay que apuntar el endpoint al bucket.
        // Requiere: composer require league/flysystem-aws-s3-v3
        'r2' => [
            'driver'                  => 's3',
            'key'                     => env('R2_ACCESS_KEY_ID'),
            'secret'                  => env('R2_SECRET_ACCESS_KEY'),
            'region'                  => 'auto',          // R2 usa "auto"
            'bucket'                  => env('R2_BUCKET'),
            'url'                     => env('R2_URL'),   // URL pública del bucket
            'public_prefix'           => env('R2_PUBLIC_PREFIX', ''), // prefijo adicional para URL pública
            'endpoint'                => env('R2_ENDPOINT'),
            'use_path_style_endpoint' => true,            // obligatorio para R2
            'root'                    => env('R2_ROOT', ''), // ej: clients/pasteleria-america
            'visibility'              => 'public',
            'throw'                   => true,            // lanzar excepción si falla la operación
            'report'                  => true,
        ],

        // ── Cloudflare R2 (sin root) ─────────────────────────────────────
        // Mismo bucket que `r2`, pero SIN R2_ROOT prefijado. Para uploads que
        // necesitan path absoluto al bucket. Caso de uso actual: logos de
        // tenant bajo `tenants/{slug}/branding/...` — escala a multi-tenant
        // sin quedar anidado dentro del root del primer tenant.
        //
        // URL pública se construye con `R2_URL + path` (no se usa public_prefix
        // ni root). Requiere que R2_URL apunte al dominio público del bucket
        // entero, no a un subpath.
        'r2_root' => [
            'driver'                  => 's3',
            'key'                     => env('R2_ACCESS_KEY_ID'),
            'secret'                  => env('R2_SECRET_ACCESS_KEY'),
            'region'                  => 'auto',
            'bucket'                  => env('R2_BUCKET'),
            'url'                     => env('R2_URL'),
            'endpoint'                => env('R2_ENDPOINT'),
            'use_path_style_endpoint' => true,
            'root'                    => '',
            'visibility'              => 'public',
            'throw'                   => true,
            'report'                  => true,
        ],

    ],

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
