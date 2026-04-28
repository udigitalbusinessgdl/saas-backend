<?php

/**
 * Catálogo de módulos del admin habilitables por tenant.
 *
 * Cada módulo tiene:
 *   - label: nombre humano (form de tenant + sidebar).
 *   - route_prefix: prefix de nombre de ruta usado por el middleware
 *     `module:{slug}` para gatear y por el sidebar para resaltar item activo.
 *
 * `core` NO es toggle-able: dashboard y profile siempre están habilitados.
 *
 * Para agregar un módulo nuevo:
 *   1. Entrada en `modules` con label y route_prefix.
 *   2. Asignarlo a un grupo en `groups`.
 *   3. Aplicar middleware module:{slug} a sus rutas en routes/web.php.
 *   4. Si tiene API pública, aplicar middleware módulo allá también.
 *   5. Migración separada para backfill de tenants existentes (no se hace solo).
 */

return [

    'core' => ['dashboard', 'profile'],

    'modules' => [
        'orders'          => ['label' => 'Pedidos',                'route_prefix' => 'admin.orders.*'],
        'promotions'      => ['label' => 'Promociones',            'route_prefix' => 'admin.promotions.*'],
        'leads'           => ['label' => 'Leads',                  'route_prefix' => 'admin.leads.*'],
        'appointments'    => ['label' => 'Citas',                  'route_prefix' => 'admin.appointments.*'],
        'integrations'    => ['label' => 'Integraciones',          'route_prefix' => 'admin.integrations.*'],
        'categories'      => ['label' => 'Categorías',             'route_prefix' => 'admin.categories.*'],
        'products'        => ['label' => 'Productos',              'route_prefix' => 'admin.products.*'],
        'locations'       => ['label' => 'Sucursales',             'route_prefix' => 'admin.locations.*'],
        'media'           => ['label' => 'Media',                  'route_prefix' => 'admin.media.*'],
        'users'           => ['label' => 'Usuarios',               'route_prefix' => 'admin.users.*'],
        'portal_settings' => ['label' => 'Configuración general',  'route_prefix' => 'admin.settings.*'],
        'galleries'       => ['label' => 'Galería',                'route_prefix' => 'admin.galleries.*'],
        'blog_posts'      => ['label' => 'Blogs',                  'route_prefix' => 'admin.blog-posts.*'],
        'testimonials'    => ['label' => 'Testimonios',            'route_prefix' => 'admin.testimonials.*'],
        'collaborators'   => ['label' => 'Colaboradores',          'route_prefix' => 'admin.collaborators.*'],
    ],

    // Orden de grupos = orden visual en el form de tenant y agrupación
    // conceptual en sidebar.
    'groups' => [
        'sales' => [
            'label'   => 'Ventas',
            'modules' => ['orders', 'promotions'],
        ],
        'crm' => [
            'label'   => 'CRM',
            'modules' => ['leads', 'appointments'],
        ],
        'settings_integrations' => [
            'label'   => 'Configuraciones e Integraciones',
            'modules' => ['integrations'],
        ],
        'catalog' => [
            'label'   => 'Catálogo',
            'modules' => ['categories', 'products', 'locations'],
        ],
        'resources' => [
            'label'   => 'Recursos',
            'modules' => ['media'],
        ],
        'team' => [
            'label'   => 'Equipo',
            'modules' => ['users'],
        ],
        'portal' => [
            'label'   => 'Portal del cliente',
            'modules' => ['portal_settings', 'galleries', 'blog_posts', 'testimonials', 'collaborators'],
        ],
    ],
];
