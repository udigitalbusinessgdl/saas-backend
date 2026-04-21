<?php

return [

    // ── Autenticación ─────────────────────────────────────────────────────────
    'auth' => [
        'failed'   => 'Credenciales incorrectas. Intenta de nuevo.',
        'throttle' => 'Demasiados intentos. Por favor espera :seconds segundos.',
    ],

    // ── Navegación ────────────────────────────────────────────────────────────
    'nav' => [
        'dashboard'  => 'Dashboard',
        'categories' => 'Categorías',
        'products'   => 'Productos',
        'promotions' => 'Promociones',
        'media'      => 'Media',
        'logout'     => 'Cerrar sesión',
    ],

    // ── Dashboard ─────────────────────────────────────────────────────────────
    'dashboard' => [
        'title'      => 'Dashboard',
        'welcome'    => 'Bienvenido al panel de administración.',
        'products'   => 'Productos',
        'categories' => 'Categorías',
        'promotions' => 'Promociones',
        'published'  => 'Publicados',
        'drafts'     => 'Borradores',
    ],

    // ── Categorías ────────────────────────────────────────────────────────────
    'categories' => [
        'title'    => 'Categorías',
        'new'      => 'Nueva categoría',
        'created'  => 'Categoría creada correctamente.',
        'updated'  => 'Categoría actualizada correctamente.',
        'deleted'  => 'Categoría eliminada (se puede restaurar).',
        'restored' => 'Categoría restaurada como borrador.',
        'published'=> 'Categoría publicada.',
        'archived' => 'Categoría archivada.',

        'fields' => [
            'name'        => 'Nombre',
            'description' => 'Descripción',
            'slug'        => 'Slug',
            'sort_order'  => 'Orden',
            'status'      => 'Estado',
        ],
    ],

    // ── Productos ─────────────────────────────────────────────────────────────
    'products' => [
        'title'    => 'Productos',
        'new'      => 'Nuevo producto',
        'created'  => 'Producto creado correctamente.',
        'updated'  => 'Producto actualizado correctamente.',
        'deleted'  => 'Producto eliminado (se puede restaurar).',
        'restored' => 'Producto restaurado como borrador.',
        'published'=> 'Producto publicado.',
        'archived' => 'Producto archivado.',

        'fields' => [
            'name'                => 'Nombre',
            'description'         => 'Descripción',
            'ingredients'         => 'Ingredientes',
            'slug'                => 'Slug',
            'sku'                 => 'SKU',
            'price'               => 'Precio',
            'product_category_id' => 'Categoría',
            'sort_order'          => 'Orden',
            'status'              => 'Estado',
        ],
    ],

    // ── Promociones ───────────────────────────────────────────────────────────
    'promotions' => [
        'title'    => 'Promociones',
        'new'      => 'Nueva promoción',
        'created'  => 'Promoción creada correctamente.',
        'updated'  => 'Promoción actualizada correctamente.',
        'deleted'  => 'Promoción eliminada (se puede restaurar).',
        'restored' => 'Promoción restaurada como borrador.',
        'published'=> 'Promoción publicada.',
        'archived' => 'Promoción archivada.',

        'fields' => [
            'title'      => 'Título',
            'subtitle'   => 'Subtítulo',
            'slug'       => 'Slug',
            'priority'   => 'Prioridad',
            'start_at'   => 'Inicio',
            'end_at'     => 'Fin',
            'status'     => 'Estado',
            'media'      => 'Imagen',
            'products'   => 'Productos vinculados',
        ],
    ],

    // ── Media ─────────────────────────────────────────────────────────────────
    'media' => [
        'uploaded' => 'Archivo subido correctamente.',
        'deleted'  => 'Archivo eliminado.',
        'restored' => 'Archivo restaurado correctamente.',
        'attached' => 'Archivo vinculado al producto.',
        'detached' => 'Archivo desvinculado del producto.',

        'fields' => [
            'file'     => 'Archivo',
            'alt_text' => 'Texto alternativo',
            'filename' => 'Nombre de archivo',
            'size'     => 'Tamaño',
            'type'     => 'Tipo',
            'disk'     => 'Disco',
            'uploaded' => 'Subido',
            'by'       => 'Por',
        ],
    ],

    // ── Galerías ──────────────────────────────────────────────────────────────
    'galleries' => [
        'title'        => 'Galerías',
        'new'          => 'Nueva galería',
        'created'      => 'Galería creada correctamente.',
        'updated'      => 'Galería actualizada correctamente.',
        'deleted'      => 'Galería eliminada (se puede restaurar).',
        'restored'     => 'Galería restaurada como borrador.',
        'published'    => 'Galería publicada.',
        'archived'     => 'Galería archivada.',
        'item_added'   => 'Imagen agregada a la galería.',
        'item_removed' => 'Imagen eliminada de la galería.',

        'fields' => [
            'name'        => 'Nombre',
            'description' => 'Descripción',
            'slug'        => 'Slug',
            'sort_order'  => 'Orden',
            'status'      => 'Estado',
            'items'       => 'Imágenes',
            'caption'     => 'Pie de foto',
        ],
    ],

    // ── Precios ───────────────────────────────────────────────────────────────
    'prices' => [
        'updated' => 'Precio actualizado correctamente.',

        'fields' => [
            'amount'        => 'Precio',
            'currency_code' => 'Moneda',
            'notes'         => 'Motivo del cambio',
        ],
    ],

    // ── Estados ───────────────────────────────────────────────────────────────
    'status' => [
        'draft'     => 'Borrador',
        'published' => 'Publicado',
        'archived'  => 'Archivado',
        'deleted'   => 'Eliminado',
    ],

    // ── Roles ─────────────────────────────────────────────────────────────────
    'roles' => [
        'owner'  => 'Propietario',
        'admin'  => 'Administrador',
        'editor' => 'Editor',
        'viewer' => 'Visualizador',
    ],

];
