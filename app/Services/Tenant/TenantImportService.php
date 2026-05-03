<?php

namespace App\Services\Tenant;

use App\Enums\ContentStatus;
use App\Enums\UserRole;
use App\Models\AppointmentType;
use App\Models\LeadType;
use App\Models\Location;
use App\Models\LocationTranslation;
use App\Models\MediaAsset;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductCategoryTranslation;
use App\Models\ProductTranslation;
use App\Models\ProductType;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Importa un payload de `tenant-export v1` a este entorno.
 *
 * Idempotente:
 *   - Tenant: `updateOrCreate` por `slug`. Si ya existe, conserva el id.
 *   - Tipos lead/appointment/product (globales): `updateOrCreate` por `slug`
 *     y se re-sincroniza la asignación al tenant via la pivot.
 *   - Site settings: `updateOrCreate` por (tenant_id, key).
 *   - Locations / categorías / productos: `updateOrCreate` por (tenant_id, slug).
 *   - Traducciones: por (parent_id, lang_code).
 *
 * Assets:
 *   - Logo del tenant: descarga desde `tenant.logo_url` y se republica en R2
 *     (path `tenants/{slug}/branding/logo-...`). Si falla, se loggea y se
 *     conserva la URL original — el admin la sustituye manualmente.
 *   - Productos: solo la primera imagen (`image_url`) se descarga al disco
 *     `r2`. El resto (`additional_image_urls`) NO se baja: se reporta en el
 *     manifest `missing_assets` para subida manual. Decisión acordada:
 *     evitar 100×8 = 800 descargas que rompen timeouts y cuotas.
 *
 * Si el tenant no existe y no se proveen `admin_email`/`admin_name` se
 * lanza RuntimeException — el admin del tenant es destino-específico y NO
 * viaja en el JSON.
 */
class TenantImportService
{
    /**
     * @param  array  $payload  Decodificado del JSON v1.
     * @param  array{admin_email?: string, admin_name?: string, admin_password?: string}  $newTenantOptions
     *                         Requerido solo si el tenant no existe en este entorno.
     * @return array{tenant: Tenant, summary: array<string, int>, missing_assets: list<array>, warnings: list<string>}
     */
    public function import(array $payload, array $newTenantOptions = []): array
    {
        $this->assertSchema($payload);

        $missingAssets = [];
        $warnings      = [];
        $summary       = [
            'lead_types'        => 0,
            'appointment_types' => 0,
            'product_types'     => 0,
            'site_settings'     => 0,
            'locations'         => 0,
            'product_categories'=> 0,
            'products'          => 0,
            'downloaded_assets' => 0,
        ];

        $tenant = DB::transaction(function () use ($payload, $newTenantOptions, &$summary, &$warnings, &$missingAssets) {
            $tenant = $this->upsertTenant($payload['tenant'], $newTenantOptions, $warnings);

            // Bind del tenant en el container para que el trait BelongsToTenant
            // pueda auto-fillear `tenant_id` al crear MediaAsset, SiteSetting,
            // Location, etc. dentro de este import. El scope global TenantScope
            // se aplicará a queries — el tenant del payload ES el tenant que
            // estamos importando, así que el scope filtra a lo correcto.
            $previousBinding = app()->bound('tenant') ? app('tenant') : null;
            app()->instance('tenant', $tenant);

            try {
                $summary['lead_types']        = $this->upsertAndAssignTypes(
                    $tenant, $payload['lead_types'] ?? [], LeadType::class, 'leadTypes',
                );
                $summary['appointment_types'] = $this->upsertAndAssignTypes(
                    $tenant, $payload['appointment_types'] ?? [], AppointmentType::class, 'appointmentTypes',
                );
                $summary['product_types']     = $this->upsertAndAssignTypes(
                    $tenant, $payload['product_types'] ?? [], ProductType::class, 'productTypes',
                );

                $summary['site_settings']      = $this->upsertSiteSettings($tenant, $payload['site_settings'] ?? []);
                $summary['locations']          = $this->upsertLocations($tenant, $payload['locations'] ?? []);
                $summary['product_categories'] = $this->upsertCategories($tenant, $payload['product_categories'] ?? []);
                $summary['products']           = $this->upsertProducts(
                    $tenant, $payload['products'] ?? [], $missingAssets, $summary,
                );
            } finally {
                if ($previousBinding !== null) {
                    app()->instance('tenant', $previousBinding);
                } else {
                    app()->forgetInstance('tenant');
                }
            }

            return $tenant;
        });

        // Logo: fuera de la transacción, best-effort. Idempotencia: si el
        // tenant ya tiene logo_url seteado en este entorno, skip descarga
        // para no duplicar archivos en R2. Para forzar refresh, borrar el
        // logo desde la UI antes de re-importar.
        $existingLogo = $tenant->fresh()->logo_url;
        if (! empty($payload['tenant']['logo_url']) && empty($existingLogo)) {
            $newLogoUrl = $this->downloadAndStoreLogo($tenant, $payload['tenant']['logo_url']);
            if ($newLogoUrl !== null) {
                $tenant->update(['logo_url' => $newLogoUrl]);
                $summary['downloaded_assets']++;
            } else {
                $warnings[] = 'No se pudo descargar el logo. Súbelo manualmente desde Editar tenant.';
            }
        }

        return [
            'tenant'         => $tenant->fresh(),
            'summary'        => $summary,
            'missing_assets' => $missingAssets,
            'warnings'       => $warnings,
        ];
    }

    private function assertSchema(array $payload): void
    {
        $version = $payload['schema_version'] ?? null;

        if ($version !== TenantExportService::SCHEMA_VERSION) {
            throw new RuntimeException(sprintf(
                'Schema del export incompatible: se esperaba versión %d, recibido %s.',
                TenantExportService::SCHEMA_VERSION,
                var_export($version, true),
            ));
        }

        if (empty($payload['tenant']['slug']) || empty($payload['tenant']['name'])) {
            throw new RuntimeException('El payload no contiene un tenant válido (slug y name son obligatorios).');
        }
    }

    private function upsertTenant(array $data, array $newTenantOptions, array &$warnings): Tenant
    {
        $existing = Tenant::withTrashed()->where('slug', $data['slug'])->first();

        if ($existing !== null) {
            if ($existing->trashed()) {
                $existing->restore();
                $warnings[] = "El tenant '{$data['slug']}' estaba archivado y fue restaurado.";
            }

            $existing->update([
                'name'             => $data['name'],
                'status'           => $data['status'] ?? 'active',
                'primary_color'    => $data['primary_color'] ?? $existing->primary_color,
                'accent_color'     => $data['accent_color'] ?? $existing->accent_color,
                'default_currency' => $data['default_currency'] ?? $existing->default_currency,
                'settings'         => $data['settings'] ?? $existing->settings,
                'enabled_modules'  => $this->sanitizeModules($data['enabled_modules'] ?? []),
            ]);

            return $existing;
        }

        // Tenant nuevo: requiere datos del admin (destino-específicos).
        $email = $newTenantOptions['admin_email'] ?? null;
        $name  = $newTenantOptions['admin_name']  ?? null;

        if (! $email || ! $name) {
            throw new RuntimeException(
                "El tenant '{$data['slug']}' no existe en este entorno. Provee admin_email y admin_name para crearlo."
            );
        }

        $tenant = Tenant::create([
            'slug'             => $data['slug'],
            'name'             => $data['name'],
            'status'           => $data['status'] ?? 'active',
            'primary_color'    => $data['primary_color'] ?? '#111827',
            'accent_color'     => $data['accent_color']  ?? '#f59e0b',
            'default_currency' => $data['default_currency'] ?? config('currencies.default', 'MXN'),
            'settings'         => $data['settings'] ?? null,
            'enabled_modules'  => $this->sanitizeModules($data['enabled_modules'] ?? []),
        ]);

        $password = $newTenantOptions['admin_password'] ?? Str::random(16);

        $admin = User::firstOrCreate(
            ['email' => $email],
            ['name'  => $name, 'password' => Hash::make($password), 'is_super_admin' => false],
        );

        TenantUser::firstOrCreate(
            ['tenant_id' => $tenant->id, 'user_id' => $admin->id],
            ['role' => UserRole::Admin->value],
        );

        $warnings[] = "Tenant nuevo creado. Admin: {$email}. Password generada: {$password} (guárdala, no se mostrará de nuevo).";

        return $tenant;
    }

    /**
     * Upsert de tipos globales (LeadType / AppointmentType / ProductType) por slug
     * y re-sync de asignación al tenant via la pivot.
     */
    private function upsertAndAssignTypes(Tenant $tenant, array $types, string $modelClass, string $relationName): int
    {
        $ids = [];

        foreach ($types as $type) {
            if (empty($type['slug'])) {
                continue;
            }

            $model = $modelClass::updateOrCreate(
                ['slug' => $type['slug']],
                [
                    'label'             => $type['label']             ?? $type['slug'],
                    'singular_label'    => $type['singular_label']    ?? $type['slug'],
                    'plural_label'      => $type['plural_label']      ?? $type['slug'],
                    'description'       => $type['description']       ?? null,
                    'attributes_schema' => $type['attributes_schema'] ?? [],
                ],
            );

            $ids[] = $model->id;
        }

        $tenant->{$relationName}()->sync($ids);

        return count($ids);
    }

    private function upsertSiteSettings(Tenant $tenant, array $settings): int
    {
        foreach ($settings as $s) {
            if (empty($s['key'])) {
                continue;
            }

            SiteSetting::updateOrCreate(
                ['tenant_id' => $tenant->id, 'key' => $s['key']],
                [
                    'group'       => $s['group']       ?? 'general',
                    'value'       => $s['value']       ?? null,
                    'is_public'   => (bool) ($s['is_public'] ?? false),
                    'description' => $s['description'] ?? null,
                ],
            );
        }

        return count($settings);
    }

    private function upsertLocations(Tenant $tenant, array $locations): int
    {
        foreach ($locations as $loc) {
            if (empty($loc['slug'])) {
                continue;
            }

            $model = Location::updateOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $loc['slug']],
                [
                    'address'      => $loc['address']      ?? '',
                    'city'         => $loc['city']         ?? '',
                    'state'        => $loc['state']        ?? '',
                    'country_code' => $loc['country_code'] ?? 'MX',
                    'lat'          => $loc['lat']          ?? null,
                    'lng'          => $loc['lng']          ?? null,
                    'maps_url'     => $loc['maps_url']     ?? null,
                    'whatsapp_url' => $loc['whatsapp_url'] ?? null,
                    'phone'        => $loc['phone']        ?? null,
                    'email'        => $loc['email']        ?? null,
                    'phones'       => $loc['phones']       ?? null,
                    'is_primary'   => (bool) ($loc['is_primary'] ?? false),
                    'status'       => $loc['status']       ?? ContentStatus::Draft->value,
                    'sort_order'   => (int) ($loc['sort_order'] ?? 0),
                    'published_at' => $loc['published_at'] ?? null,
                ],
            );

            foreach ($loc['translations'] ?? [] as $t) {
                if (empty($t['lang_code'])) {
                    continue;
                }

                LocationTranslation::updateOrCreate(
                    ['location_id' => $model->id, 'lang_code' => $t['lang_code']],
                    [
                        'name'        => $t['name']        ?? '',
                        'description' => $t['description'] ?? null,
                        'hours_text'  => $t['hours_text']  ?? null,
                    ],
                );
            }
        }

        return count($locations);
    }

    private function upsertCategories(Tenant $tenant, array $categories): int
    {
        foreach ($categories as $cat) {
            if (empty($cat['slug'])) {
                continue;
            }

            $model = ProductCategory::updateOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $cat['slug']],
                [
                    'status'       => $cat['status']       ?? ContentStatus::Draft->value,
                    'sort_order'   => (int) ($cat['sort_order'] ?? 0),
                    'published_at' => $cat['published_at'] ?? null,
                ],
            );

            foreach ($cat['translations'] ?? [] as $t) {
                if (empty($t['lang_code'])) {
                    continue;
                }

                ProductCategoryTranslation::updateOrCreate(
                    ['product_category_id' => $model->id, 'lang_code' => $t['lang_code']],
                    [
                        'name'        => $t['name']        ?? '',
                        'description' => $t['description'] ?? null,
                    ],
                );
            }
        }

        return count($categories);
    }

    /**
     * Inserta/actualiza productos. Para cada producto:
     *   - Resuelve `category_slug` y `product_type_slug` → ids (en este entorno).
     *   - Descarga `image_url` (primera imagen) y la guarda como MediaAsset
     *     vinculado al producto. Si falla, registra en missing_assets.
     *   - `additional_image_urls` se reporta tal cual en missing_assets para
     *     subida manual posterior.
     */
    private function upsertProducts(Tenant $tenant, array $products, array &$missingAssets, array &$summary): int
    {
        $count = 0;

        foreach ($products as $p) {
            if (empty($p['slug'])) {
                continue;
            }

            $categoryId = null;
            if (! empty($p['category_slug'])) {
                $categoryId = ProductCategory::query()
                    ->where('tenant_id', $tenant->id)
                    ->where('slug', $p['category_slug'])
                    ->value('id');
            }

            $productTypeId = null;
            if (! empty($p['product_type_slug'])) {
                $productTypeId = ProductType::where('slug', $p['product_type_slug'])->value('id');
            }

            $product = Product::updateOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => $p['slug']],
                [
                    'product_category_id' => $categoryId,
                    'product_type_id'     => $productTypeId,
                    'sku'                 => $p['sku']        ?? null,
                    'price'               => $p['price']      ?? null,
                    'status'              => $p['status']     ?? ContentStatus::Draft->value,
                    'sort_order'          => (int) ($p['sort_order'] ?? 0),
                    'published_at'        => $p['published_at'] ?? null,
                    'attributes'          => $p['attributes'] ?? [],
                    // image_path se actualiza después si la descarga es exitosa
                ],
            );

            foreach ($p['translations'] ?? [] as $t) {
                if (empty($t['lang_code'])) {
                    continue;
                }

                ProductTranslation::updateOrCreate(
                    ['product_id' => $product->id, 'lang_code' => $t['lang_code']],
                    [
                        'name'        => $t['name']        ?? '',
                        'description' => $t['description'] ?? null,
                    ],
                );
            }

            // Primera imagen: descarga + materialización como MediaAsset.
            // Idempotencia: si el producto ya tiene image_path seteado, skip
            // descarga para no duplicar MediaAssets en re-imports. Para forzar
            // actualización, borrar la imagen primaria desde el admin antes.
            if (! empty($p['image_url']) && empty($product->image_path)) {
                $newPath = $this->downloadAndStoreProductImage($tenant, $product, $p['image_url']);
                if ($newPath !== null) {
                    $product->update(['image_path' => $newPath['url']]);
                    $summary['downloaded_assets']++;
                } else {
                    $missingAssets[] = [
                        'kind'         => 'product_primary_image',
                        'product_slug' => $p['slug'],
                        'image_index'  => 0,
                        'url'          => $p['image_url'],
                        'reason'       => 'download_failed',
                    ];
                }
            }

            // Imágenes adicionales: NO se descargan (decisión acordada).
            foreach ($p['additional_image_urls'] ?? [] as $idx => $url) {
                $missingAssets[] = [
                    'kind'         => 'product_gallery_image',
                    'product_slug' => $p['slug'],
                    'image_index'  => $idx + 1,
                    'url'          => $url,
                    'reason'       => 'manual_upload_required',
                ];
            }

            $count++;
        }

        return $count;
    }

    /**
     * Descarga el logo desde la URL del export y lo republica en R2 bajo
     * `tenants/{slug}/branding/logo-{hash}.{ext}` (mismo path que el upload
     * normal). Devuelve la URL pública del nuevo asset, o null si falla.
     */
    private function downloadAndStoreLogo(Tenant $tenant, string $url): ?string
    {
        $bytes = $this->fetchUrl($url);
        if ($bytes === null) {
            return null;
        }

        $ext  = $this->guessExtensionFromUrl($url, 'png');
        $hash = Str::random(10);
        $path = sprintf('tenants/%s/branding/logo-%s.%s', $tenant->slug, $hash, $ext);

        try {
            Storage::disk(TenantBrandingService::DISK)->put($path, $bytes, 'public');
        } catch (\Throwable $e) {
            Log::error('TenantImportService: error guardando logo descargado', [
                'tenant_id' => $tenant->id,
                'path'      => $path,
                'error'     => $e->getMessage(),
            ]);

            return null;
        }

        $base = rtrim((string) config('filesystems.disks.'.TenantBrandingService::DISK.'.url'), '/');

        return $base.'/'.ltrim($path, '/');
    }

    /**
     * Descarga la primera imagen del producto y crea un MediaAsset + vínculo
     * en `mediables`. Devuelve `['url' => ..., 'asset_id' => ...]` o null.
     *
     * NOTA importante: persistimos la URL pública en `products.image_path`
     * para mantener el comportamiento actual del seeder Hernandez (donde
     * `image_path` ya es una URL externa). Cuando el sistema unifique a
     * MediaAsset puro, este método deberá actualizarse.
     */
    private function downloadAndStoreProductImage(Tenant $tenant, Product $product, string $url): ?array
    {
        $bytes = $this->fetchUrl($url);
        if ($bytes === null) {
            return null;
        }

        $ext      = $this->guessExtensionFromUrl($url, 'jpg');
        $filename = Str::uuid().'.'.$ext;
        $path     = sprintf('media/%s/%s/%s', now()->format('Y'), now()->format('m'), $filename);

        try {
            Storage::disk('r2')->put($path, $bytes, 'public');
        } catch (\Throwable $e) {
            Log::error('TenantImportService: error guardando imagen de producto', [
                'tenant_id'    => $tenant->id,
                'product_slug' => $product->slug,
                'path'         => $path,
                'error'        => $e->getMessage(),
            ]);

            return null;
        }

        $asset = MediaAsset::create([
            'tenant_id' => $tenant->id,
            'disk'      => 'r2',
            'path'      => $path,
            'filename'  => basename(parse_url($url, PHP_URL_PATH) ?: $filename),
            'mime_type' => $this->guessMimeFromExtension($ext),
            'size'      => strlen($bytes),
        ]);

        // Vincular como imagen primaria del producto. La pivot `mediables`
        // tiene tenant_id NOT NULL, y la relación no lo declara en withPivot,
        // así que lo pasamos explícito en el array de attach.
        $product->media()->attach($asset->id, [
            'collection' => 'gallery',
            'sort_order' => 0,
            'tenant_id'  => $tenant->id,
        ]);

        return [
            'url'      => $asset->publicUrl(),
            'asset_id' => $asset->id,
        ];
    }

    private function fetchUrl(string $url): ?string
    {
        try {
            $response = Http::timeout(20)->get($url);
            if (! $response->successful()) {
                Log::warning('TenantImportService: descarga falló con status', [
                    'url'    => $url,
                    'status' => $response->status(),
                ]);

                return null;
            }

            return $response->body();
        } catch (\Throwable $e) {
            Log::warning('TenantImportService: descarga lanzó excepción', [
                'url'   => $url,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private function guessExtensionFromUrl(string $url, string $default): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?: '';
        $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION) ?: $default);

        // Sanea extensiones raras tipo `?v=1` mal parseadas.
        return preg_match('/^[a-z0-9]{2,5}$/', $ext) ? $ext : $default;
    }

    private function guessMimeFromExtension(string $ext): string
    {
        return match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png'         => 'image/png',
            'gif'         => 'image/gif',
            'webp'        => 'image/webp',
            'svg'         => 'image/svg+xml',
            default       => 'application/octet-stream',
        };
    }

    private function sanitizeModules(array $slugs): array
    {
        $allowed = array_keys(config('modules.modules', []));

        return array_values(array_unique(array_intersect($slugs, $allowed)));
    }
}
