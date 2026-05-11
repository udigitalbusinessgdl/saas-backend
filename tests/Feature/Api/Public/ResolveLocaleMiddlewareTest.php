<?php

namespace Tests\Feature\Api\Public;

use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cobertura del middleware ResolveLocale en `/api/v1/*`:
 *   - ?lang=xx tiene precedencia sobre Accept-Language.
 *   - Locale no soportado por el tenant → fallback al default_locale.
 *   - Header Content-Language devuelto correctamente.
 *   - Tenant mono-idioma siempre devuelve su único locale.
 */
class ResolveLocaleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    private function bilingualTenant(): Tenant
    {
        return $this->setupTenant([
            'default_locale'    => 'es',
            'supported_locales' => ['es', 'en'],
            'enabled_modules'   => array_keys(config('modules.modules', [])),
        ]);
    }

    private function publishedProductInTenant(Tenant $tenant): Product
    {
        return Product::factory()
            ->withTranslation('Pastel ES', langCode: 'es')
            ->published()
            ->create();
    }

    public function test_lang_query_param_wins_and_sets_content_language_header(): void
    {
        $tenant = $this->bilingualTenant();
        $this->publishedProductInTenant($tenant);

        $response = $this
            ->withHeader('X-Tenant-Slug', $tenant->slug)
            ->withHeader('Accept-Language', 'es-MX')
            ->getJson(route('api.v1.products.index', ['lang' => 'en']));

        $response->assertOk();
        $this->assertSame('en', $response->headers->get('Content-Language'));
        $response->assertJsonPath('meta.locale', 'en');
    }

    public function test_unsupported_lang_falls_back_to_tenant_default(): void
    {
        $tenant = $this->bilingualTenant();
        $this->publishedProductInTenant($tenant);

        $response = $this
            ->withHeader('X-Tenant-Slug', $tenant->slug)
            ->getJson(route('api.v1.products.index', ['lang' => 'fr']));

        $response->assertOk();
        $this->assertSame('es', $response->headers->get('Content-Language'));
        $response->assertJsonPath('meta.locale', 'es');
    }

    public function test_mono_locale_tenant_always_returns_primary(): void
    {
        $tenant = $this->setupTenant([
            'default_locale'    => 'es',
            'supported_locales' => ['es'],
            'enabled_modules'   => array_keys(config('modules.modules', [])),
        ]);
        $this->publishedProductInTenant($tenant);

        $response = $this
            ->withHeader('X-Tenant-Slug', $tenant->slug)
            ->getJson(route('api.v1.products.index', ['lang' => 'en']));

        $response->assertOk();
        $this->assertSame('es', $response->headers->get('Content-Language'));
    }

    public function test_accept_language_used_when_no_lang_query(): void
    {
        $tenant = $this->bilingualTenant();
        $this->publishedProductInTenant($tenant);

        $response = $this
            ->withHeader('X-Tenant-Slug', $tenant->slug)
            ->withHeader('Accept-Language', 'en-US,en;q=0.8,es;q=0.5')
            ->getJson(route('api.v1.products.index'));

        $response->assertOk();
        $this->assertSame('en', $response->headers->get('Content-Language'));
    }
}
