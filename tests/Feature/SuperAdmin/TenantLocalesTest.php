<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cobertura del flujo super-admin para gestionar locales del tenant.
 *
 * - Crear/editar `supported_locales` y `default_locale`.
 * - Validación cruzada: default_locale debe estar en supported_locales.
 * - Política soft-delete: quitar locale conserva las traducciones existentes.
 */
class TenantLocalesTest extends TestCase
{
    use RefreshDatabase;

    private function basePayload(array $overrides = []): array
    {
        return array_merge([
            'slug'                => 'bilingual-bakery',
            'name'                => 'Bilingual Bakery',
            'status'              => 'active',
            'primary_color'       => '#111827',
            'accent_color'        => '#f59e0b',
            'default_currency'    => 'MXN',
            'supported_locales'   => ['es', 'en'],
            'default_locale'      => 'es',
            'admin_name'          => 'Owner',
            'admin_email'         => 'owner@bilingual.test',
            'admin_password_mode' => 'generate',
        ], $overrides);
    }

    public function test_super_admin_can_create_bilingual_tenant(): void
    {
        $admin = $this->superAdminUser();

        $this->actingAs($admin)
            ->post(route('super-admin.tenants.store'), $this->basePayload());

        $tenant = Tenant::where('slug', 'bilingual-bakery')->first();
        $this->assertNotNull($tenant);
        $this->assertSame(['es', 'en'], $tenant->supported_locales);
        $this->assertSame('es', $tenant->default_locale);
    }

    public function test_default_locale_must_be_in_supported_locales(): void
    {
        $admin = $this->superAdminUser();

        $this->actingAs($admin)
            ->post(route('super-admin.tenants.store'), $this->basePayload([
                'supported_locales' => ['es'],
                'default_locale'    => 'en',         // no está en supported
            ]))
            ->assertSessionHasErrors('default_locale');
    }

    public function test_unsupported_locale_codes_are_rejected(): void
    {
        $admin = $this->superAdminUser();

        $this->actingAs($admin)
            ->post(route('super-admin.tenants.store'), $this->basePayload([
                'supported_locales' => ['es', 'fr'],   // fr no está en config/locales.php
                'default_locale'    => 'es',
            ]))
            ->assertSessionHasErrors('supported_locales.1');
    }

    public function test_supported_locales_required_at_least_one(): void
    {
        $admin = $this->superAdminUser();

        $this->actingAs($admin)
            ->post(route('super-admin.tenants.store'), $this->basePayload([
                'supported_locales' => [],
                'default_locale'    => 'es',
            ]))
            ->assertSessionHasErrors('supported_locales');
    }

    public function test_removing_locale_preserves_existing_translations_soft(): void
    {
        // Tenant bilingüe con traducción EN en un producto.
        $tenant = $this->setupTenant([
            'supported_locales' => ['es', 'en'],
            'default_locale'    => 'es',
            'default_currency'  => 'MXN',
            'enabled_modules'   => array_keys(config('modules.modules', [])),
        ]);

        $product = Product::factory()->withTranslation('Pastel', langCode: 'es')->create();
        $product->translations()->create(['lang_code' => 'en', 'name' => 'Cake']);

        // Super-admin remueve EN de supported_locales.
        $admin = $this->superAdminUser();
        $this->actingAs($admin)
            ->put(route('super-admin.tenants.update', $tenant), [
                'slug'              => $tenant->slug,
                'name'              => $tenant->name,
                'status'            => 'active',
                'primary_color'     => $tenant->primary_color,
                'accent_color'      => $tenant->accent_color,
                'default_currency'  => $tenant->default_currency,
                'supported_locales' => ['es'],
                'default_locale'    => 'es',
            ])
            ->assertSessionHasNoErrors();

        // La traducción EN sigue existiendo (soft).
        $this->assertDatabaseHas('product_translations', [
            'product_id' => $product->id,
            'lang_code'  => 'en',
            'name'       => 'Cake',
        ]);

        // Pero el tenant ya solo soporta ES.
        $tenant->refresh();
        $this->assertSame(['es'], $tenant->supported_locales);
    }
}
