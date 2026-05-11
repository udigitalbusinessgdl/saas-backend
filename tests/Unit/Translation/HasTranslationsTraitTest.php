<?php

namespace Tests\Unit\Translation;

use App\Models\Product;
use App\Support\Locale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cobertura del trait HasTranslations: resolución del locale activo con
 * fallback al primario del tenant y al fallback del sistema.
 */
class HasTranslationsTraitTest extends TestCase
{
    use RefreshDatabase;

    public function test_translation_returns_active_locale_when_present(): void
    {
        $this->setupTenant(['default_locale' => 'es', 'supported_locales' => ['es', 'en']]);
        app()->setLocale('en');

        $product = Product::factory()->withTranslation('Pastel ES', langCode: 'es')->create();
        $product->translations()->create([
            'lang_code' => 'en',
            'name'      => 'Cake EN',
        ]);
        $product->load('translations');

        $this->assertSame('Cake EN', $product->translation()->name);
        $this->assertSame('Cake EN', $product->translatedAttribute('name'));
    }

    public function test_translation_falls_back_to_tenant_default_when_active_missing(): void
    {
        $this->setupTenant(['default_locale' => 'es', 'supported_locales' => ['es', 'en']]);
        app()->setLocale('en');

        // Solo cargamos la traducción ES; pedimos EN.
        $product = Product::factory()->withTranslation('Pastel ES', langCode: 'es')->create();
        $product->load('translations');

        $this->assertSame('Pastel ES', $product->translation()->name);
        $this->assertFalse($product->hasTranslation('en'));
        $this->assertContains('en', $product->missingLocales());
    }

    public function test_missing_locales_empty_when_all_present(): void
    {
        $this->setupTenant(['default_locale' => 'es', 'supported_locales' => ['es', 'en']]);

        $product = Product::factory()->withTranslation('Pastel', langCode: 'es')->create();
        $product->translations()->create(['lang_code' => 'en', 'name' => 'Cake']);
        $product->load('translations');

        $this->assertSame([], $product->missingLocales());
    }

    public function test_mono_locale_tenant_has_no_missing_locales(): void
    {
        $this->setupTenant(['default_locale' => 'es', 'supported_locales' => ['es']]);

        $product = Product::factory()->withTranslation('Pastel', langCode: 'es')->create();
        $product->load('translations');

        $this->assertSame([], $product->missingLocales());
    }

    public function test_locale_helper_tenant_supported_filters_against_system(): void
    {
        $this->setupTenant(['default_locale' => 'es', 'supported_locales' => ['es', 'en', 'pt']]);

        // 'pt' no está en config/locales.php → debe filtrarse.
        $supported = Locale::tenantSupported();

        $this->assertContains('es', $supported);
        $this->assertContains('en', $supported);
        $this->assertNotContains('pt', $supported);
    }
}
