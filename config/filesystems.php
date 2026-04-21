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

    ],

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
