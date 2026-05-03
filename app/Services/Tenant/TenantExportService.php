<?php

namespace App\Services\Tenant;

use App\Models\Location;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SiteSetting;
use App\Models\Tenant;

/**
 * Serializa la configuración de un tenant a un payload JSON portable
 * (`tenant-export v1`) para mover entre staging y prod.
 *
 * Qué incluye:
 *   - Tenant: slug, name, status, colores, currency, modules, logo_url, settings.
 *   - Tipos asignados (lead/appointment/product): copia completa del schema —
 *     en destino se hace `updateOrCreate` por slug en la tabla global y se
 *     re-sincroniza la asignación al tenant.
 *   - Site settings (por tenant).
 *   - Locations + traducciones.
 *   - Opcionalmente: productos + categorías + traducciones.
 *
 * Qué NO incluye (deliberado, fuera del scope MVP):
 *   - Datos transaccionales: leads, appointments, orders, audit logs.
 *   - Usuarios (el admin del tenant es destino-específico).
 *   - Blogs, testimonios, colaboradores, galleries, promotions.
 *   - Credenciales (SMTP, payment) — son secretos por entorno.
 *
 * Estrategia de assets: el JSON solo guarda URLs públicas. El importer
 * descarga el logo y la primera imagen de cada producto; el resto se reporta
 * como `missing_assets` para subida manual posterior. Trade-off acordado:
 * 800 imágenes (100 productos × 8) son demasiadas para descarga automática
 * sin riesgo de timeouts/cuotas.
 */
class TenantExportService
{
    public const SCHEMA_VERSION = 1;

    public function export(Tenant $tenant, bool $includeProducts = false): array
    {
        $payload = [
            '$schema'         => 'tenant-export/v1',
            'schema_version'  => self::SCHEMA_VERSION,
            'exported_at'     => now()->toIso8601String(),
            'exported_from'   => rtrim((string) config('app.url'), '/'),
            'options'         => [
                'include_products' => $includeProducts,
            ],
            'tenant'             => $this->serializeTenant($tenant),
            'lead_types'         => $this->serializeAssignedTypes($tenant->leadTypes()->get()),
            'appointment_types'  => $this->serializeAssignedTypes($tenant->appointmentTypes()->get()),
            'product_types'      => $this->serializeAssignedTypes($tenant->productTypes()->get()),
            'site_settings'      => $this->serializeSiteSettings($tenant),
            'locations'          => $this->serializeLocations($tenant),
        ];

        if ($includeProducts) {
            $payload['product_categories'] = $this->serializeCategories($tenant);
            $payload['products']           = $this->serializeProducts($tenant);
        }

        return $payload;
    }

    private function serializeTenant(Tenant $tenant): array
    {
        return [
            'slug'             => $tenant->slug,
            'name'             => $tenant->name,
            'status'           => $tenant->status,
            'primary_color'    => $tenant->primary_color,
            'accent_color'     => $tenant->accent_color,
            'default_currency' => $tenant->default_currency,
            'logo_url'         => $tenant->logo_url,
            'settings'         => $tenant->settings,
            'enabled_modules'  => $tenant->enabled_modules ?? [],
        ];
    }

    private function serializeAssignedTypes(\Illuminate\Support\Collection $types): array
    {
        return $types->map(fn ($type) => [
            'slug'              => $type->slug,
            'label'             => $type->label,
            'singular_label'    => $type->singular_label,
            'plural_label'      => $type->plural_label,
            'description'       => $type->description,
            'attributes_schema' => $type->attributes_schema ?? [],
        ])->values()->all();
    }

    private function serializeSiteSettings(Tenant $tenant): array
    {
        return SiteSetting::query()
            ->where('tenant_id', $tenant->id)
            ->orderBy('group')
            ->orderBy('key')
            ->get()
            ->map(fn (SiteSetting $s) => [
                'key'         => $s->key,
                'group'       => $s->group,
                'value'       => $s->value,
                'is_public'   => $s->is_public,
                'description' => $s->description,
            ])
            ->values()
            ->all();
    }

    private function serializeLocations(Tenant $tenant): array
    {
        return Location::query()
            ->where('tenant_id', $tenant->id)
            ->with('translations')
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Location $loc) => [
                'slug'         => $loc->slug,
                'address'      => $loc->address,
                'city'         => $loc->city,
                'state'        => $loc->state,
                'country_code' => $loc->country_code,
                'lat'          => $loc->lat !== null ? (float) $loc->lat : null,
                'lng'          => $loc->lng !== null ? (float) $loc->lng : null,
                'maps_url'     => $loc->maps_url ?? null,
                'whatsapp_url' => $loc->whatsapp_url ?? null,
                'phone'        => $loc->phone,
                'email'        => $loc->email,
                'phones'       => $loc->phones ?? null,
                'is_primary'   => (bool) $loc->is_primary,
                'status'       => $loc->status instanceof \BackedEnum ? $loc->status->value : $loc->status,
                'sort_order'   => (int) $loc->sort_order,
                'published_at' => $loc->published_at?->toIso8601String(),
                'translations' => $loc->translations->map(fn ($t) => [
                    'lang_code'   => $t->lang_code,
                    'name'        => $t->name,
                    'description' => $t->description,
                    'hours_text'  => $t->hours_text,
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }

    private function serializeCategories(Tenant $tenant): array
    {
        return ProductCategory::query()
            ->where('tenant_id', $tenant->id)
            ->with('translations')
            ->orderBy('sort_order')
            ->get()
            ->map(fn (ProductCategory $cat) => [
                'slug'         => $cat->slug,
                'status'       => $cat->status instanceof \BackedEnum ? $cat->status->value : $cat->status,
                'sort_order'   => (int) $cat->sort_order,
                'published_at' => $cat->published_at?->toIso8601String(),
                'translations' => $cat->translations->map(fn ($t) => [
                    'lang_code'   => $t->lang_code,
                    'name'        => $t->name,
                    'description' => $t->description,
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Productos con primera imagen marcada como `image_url` (a descargar) y
     * el resto como `additional_image_urls` (info-only, irán al reporte
     * `missing_assets` del importer para subida manual).
     */
    private function serializeProducts(Tenant $tenant): array
    {
        return Product::query()
            ->where('tenant_id', $tenant->id)
            ->with(['translations', 'category', 'productType', 'galleryImages'])
            ->orderBy('sort_order')
            ->get()
            ->map(function (Product $product) {
                $galleryUrls = $product->galleryImages
                    ->map(fn ($asset) => $asset->publicUrl())
                    ->values()
                    ->all();

                $primary    = $product->image_path ?: ($galleryUrls[0] ?? null);
                $additional = array_values(array_filter(
                    $galleryUrls,
                    fn (string $url) => $url !== $primary,
                ));

                return [
                    'slug'                  => $product->slug,
                    'sku'                   => $product->sku,
                    'price'                 => $product->price !== null ? (float) $product->price : null,
                    'status'                => $product->status instanceof \BackedEnum ? $product->status->value : $product->status,
                    'sort_order'            => (int) $product->sort_order,
                    'published_at'          => $product->published_at?->toIso8601String(),
                    'category_slug'         => $product->category?->slug,
                    'product_type_slug'     => $product->productType?->slug,
                    'image_url'             => $primary,
                    'additional_image_urls' => $additional,
                    'attributes'            => $product->attributes ?? [],
                    'translations'          => $product->translations->map(fn ($t) => [
                        'lang_code'   => $t->lang_code,
                        'name'        => $t->name,
                        'description' => $t->description,
                    ])->values()->all(),
                ];
            })
            ->values()
            ->all();
    }
}
