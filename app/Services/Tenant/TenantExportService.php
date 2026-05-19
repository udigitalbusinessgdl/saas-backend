<?php

namespace App\Services\Tenant;

use App\Models\BlogPost;
use App\Models\Collaborator;
use App\Models\Gallery;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\Testimonial;

/**
 * Serializa la configuración de un tenant a un payload JSON portable
 * (`tenant-export v1`) para mover entre staging y prod.
 *
 * Dos modos (controlados por `$includeContent`):
 *
 *   1. Config-only (default): tenant + tipos asignados + site settings +
 *      sucursales + locales. Sin contenido, sin imágenes a descargar.
 *      Ideal para mover configuración entre entornos sin tocar el contenido
 *      del destino. JSON ligero (decenas de KB) y import sub-segundo.
 *
 *   2. Con contenido (`$includeContent = true`): añade productos +
 *      categorías + blog + galerías + testimonios + colaboradores, todos
 *      con sus traducciones. Las URLs de imagen viajan como strings — el
 *      importer descarga lo descargable y reporta el resto en `missing_assets`.
 *
 * Qué NO incluye nunca (fuera de scope):
 *   - Datos transaccionales: leads, appointments, orders, audit logs.
 *   - Usuarios (el admin del tenant es destino-específico).
 *   - Promociones.
 *   - Credenciales (SMTP, payment) — son secretos por entorno.
 *
 * Estrategia de assets en modo contenido: el JSON solo guarda URLs públicas.
 * El importer descarga el logo y la primera imagen de cada producto; el resto
 * se reporta como `missing_assets` para subida manual posterior. Trade-off
 * acordado: 800 imágenes (100 productos × 8) son demasiadas para descarga
 * automática sin riesgo de timeouts/cuotas.
 */
class TenantExportService
{
    public const SCHEMA_VERSION = 1;

    /**
     * @param  bool  $includeContent  Si true, añade productos + categorías + blog +
     *                                galerías + testimonios + colaboradores (con imágenes).
     *                                Si false (default), exporta sólo configuración.
     */
    public function export(Tenant $tenant, bool $includeContent = false): array
    {
        $payload = [
            '$schema'         => 'tenant-export/v1',
            'schema_version'  => self::SCHEMA_VERSION,
            'exported_at'     => now()->toIso8601String(),
            'exported_from'   => rtrim((string) config('app.url'), '/'),
            'options'         => [
                // Mantengo el nombre `include_products` por compat con exports
                // ya generados. Semánticamente ahora cubre "todo el contenido
                // con imágenes" (no sólo productos) — el importer no usa esta
                // flag, los arrays ausentes ya se ignoran por sí solos.
                'include_products' => $includeContent,
                'include_content'  => $includeContent,
            ],
            'tenant'             => $this->serializeTenant($tenant),
            'lead_types'         => $this->serializeAssignedTypes($tenant->leadTypes()->get()),
            'appointment_types'  => $this->serializeAssignedTypes($tenant->appointmentTypes()->get()),
            'product_types'      => $this->serializeAssignedTypes($tenant->productTypes()->get()),
            'site_settings'      => $this->serializeSiteSettings($tenant),
            'locations'          => $this->serializeLocations($tenant),
        ];

        if ($includeContent) {
            $payload['product_categories'] = $this->serializeCategories($tenant);
            $payload['products']           = $this->serializeProducts($tenant);
            $payload['blog_posts']         = $this->serializeBlogPosts($tenant);
            $payload['testimonials']       = $this->serializeTestimonials($tenant);
            $payload['galleries']          = $this->serializeGalleries($tenant);
            $payload['collaborators']      = $this->serializeCollaborators($tenant);
        }

        return $payload;
    }

    private function serializeTenant(Tenant $tenant): array
    {
        return [
            'slug'              => $tenant->slug,
            'name'              => $tenant->name,
            'status'            => $tenant->status,
            'primary_color'     => $tenant->primary_color,
            'accent_color'      => $tenant->accent_color,
            'default_currency'  => $tenant->default_currency,
            'logo_url'          => $tenant->logo_url,
            'settings'          => $tenant->settings,
            'enabled_modules'   => $tenant->enabled_modules ?? [],
            // i18n (ADR 0017). Campos opcionales en payloads v1: si el destino
            // los recibe, configura el tenant bilingüe; si vienen ausentes,
            // el importer asume ["es"] / "es" para compat con exports antiguos.
            'supported_locales' => $tenant->supportedLocalesList(),
            'default_locale'    => $tenant->default_locale ?: 'es',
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

    /**
     * Blog posts: solo data textual + URL de la imagen destacada (si la hay).
     * El importer descargará la imagen siguiendo la misma política que
     * productos: 1 imagen → MediaAsset, vínculo a `featured_media_id`.
     */
    private function serializeBlogPosts(Tenant $tenant): array
    {
        return BlogPost::query()
            ->where('tenant_id', $tenant->id)
            ->with(['translations', 'featuredMedia'])
            ->orderByDesc('published_at')
            ->get()
            ->map(fn (BlogPost $post) => [
                'slug'                => $post->slug,
                'status'              => $post->status instanceof \BackedEnum ? $post->status->value : $post->status,
                'published_at'        => $post->published_at?->toIso8601String(),
                'featured_image_url'  => $post->featuredMedia?->publicUrl(),
                'translations'        => $post->translations->map(fn ($t) => [
                    'lang_code'        => $t->lang_code,
                    'title'            => $t->title,
                    'subtitle'         => $t->subtitle,
                    'body'             => $t->body,
                    'meta_title'       => $t->meta_title,
                    'meta_description' => $t->meta_description,
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Testimonios: solo texto + datos del cliente. Avatar se omite — la mayoría
     * de testimonios no traen foto, y agregar descarga complica el importer
     * sin valor. Si en el futuro un tenant los usa, extender aquí.
     */
    private function serializeTestimonials(Tenant $tenant): array
    {
        return Testimonial::query()
            ->where('tenant_id', $tenant->id)
            ->with('translations')
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Testimonial $t) => [
                'customer_name'  => $t->customer_name,
                'customer_title' => $t->customer_title,
                'rating'         => (int) $t->rating,
                'status'         => $t->status instanceof \BackedEnum ? $t->status->value : $t->status,
                'sort_order'     => (int) $t->sort_order,
                'published_at'   => $t->published_at?->toIso8601String(),
                'translations'   => $t->translations->map(fn ($tr) => [
                    'lang_code' => $tr->lang_code,
                    'body'      => $tr->body,
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Galleries: cada gallery con sus URLs de imágenes en orden.
     *
     * Política asimétrica vs productos: una gallery PUEDE tener decenas de
     * imágenes (ej. 70 fotos de pasteles). El importer descargará TODAS las
     * imágenes de la gallery — porque sin imágenes la gallery está vacía y
     * no tiene sentido. El admin puede limpiar manualmente después.
     *
     * Si tenant no quiere bajarse N imágenes, simplemente no exporte
     * con-products / o suba galleries en pelotas y luego ajuste.
     */
    private function serializeGalleries(Tenant $tenant): array
    {
        return Gallery::query()
            ->where('tenant_id', $tenant->id)
            ->with(['translations', 'media'])
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Gallery $g) => [
                'slug'         => $g->slug,
                'status'       => $g->status instanceof \BackedEnum ? $g->status->value : $g->status,
                'sort_order'   => (int) $g->sort_order,
                'published_at' => $g->published_at?->toIso8601String(),
                'translations' => $g->translations->map(fn ($t) => [
                    'lang_code'   => $t->lang_code,
                    'name'        => $t->name,
                    'description' => $t->description,
                ])->values()->all(),
                'items'        => $g->media->map(fn ($asset) => [
                    'image_url' => $asset->publicUrl(),
                    'caption'   => $asset->pivot->caption ?? null,
                    'sort_order'=> (int) ($asset->pivot->sort_order ?? 0),
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Colaboradores (equipo): texto + redes + foto opcional. La foto, si
     * existe, se descarga e iza como MediaAsset → photo_media_id.
     */
    private function serializeCollaborators(Tenant $tenant): array
    {
        return Collaborator::query()
            ->where('tenant_id', $tenant->id)
            ->with(['translations', 'photo'])
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Collaborator $c) => [
                'slug'         => $c->slug,
                'full_name'    => $c->full_name,
                'role_label'   => $c->role_label,
                'email'        => $c->email,
                'phone'        => $c->phone,
                'social'       => $c->social ?? null,
                'photo_url'    => $c->photo?->publicUrl(),
                'status'       => $c->status instanceof \BackedEnum ? $c->status->value : $c->status,
                'sort_order'   => (int) $c->sort_order,
                'published_at' => $c->published_at?->toIso8601String(),
                'translations' => $c->translations->map(fn ($t) => [
                    'lang_code' => $t->lang_code,
                    'bio'       => $t->bio,
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }
}
