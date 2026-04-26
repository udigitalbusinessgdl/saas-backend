<?php

namespace Tests\Feature\Api\Public;

use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteSettingsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setupTenant();
    }

    private function setSetting(string $key, mixed $value, bool $isPublic = true): void
    {
        SiteSetting::updateOrCreate(
            ['key' => $key],
            [
                'group'     => explode('.', $key)[0],
                'value'     => $value,
                'is_public' => $isPublic,
            ]
        );
    }

    // ─── Estructura siempre estable ───────────────────────────────────────────

    public function test_api_returns_stable_structure_when_no_settings_exist(): void
    {
        $this->withTenantHeader()->getJson(route('api.v1.site-settings.index'))
             ->assertOk()
             ->assertJsonStructure([
                 'data' => [
                     'phone',
                     'email',
                     'whatsapp',
                     'social'           => ['facebook', 'instagram', 'tiktok', 'youtube', 'x'],
                     'visibility_flags' => ['phone', 'email', 'whatsapp', 'facebook', 'instagram', 'tiktok', 'youtube', 'x'],
                 ],
             ]);
    }

    public function test_api_returns_null_scalars_when_not_configured(): void
    {
        $response = $this->withTenantHeader()->getJson(route('api.v1.site-settings.index'))->assertOk();

        $data = $response->json('data');
        $this->assertNull($data['phone']);
        $this->assertNull($data['email']);
        $this->assertNull($data['whatsapp']);
    }

    public function test_social_keys_are_null_when_not_configured(): void
    {
        $response = $this->withTenantHeader()->getJson(route('api.v1.site-settings.index'))->assertOk();

        $social = $response->json('data.social');
        $this->assertNull($social['facebook']);
        $this->assertNull($social['instagram']);
        $this->assertNull($social['tiktok']);
        $this->assertNull($social['youtube']);
        $this->assertNull($social['x']);
    }

    public function test_visibility_flags_default_to_true_when_not_configured(): void
    {
        $response = $this->withTenantHeader()->getJson(route('api.v1.site-settings.index'))->assertOk();

        $flags = $response->json('data.visibility_flags');
        foreach (['phone', 'email', 'whatsapp', 'facebook', 'instagram', 'tiktok', 'youtube', 'x'] as $key) {
            $this->assertTrue($flags[$key], "Expected visibility_flags.{$key} to default to true");
        }
    }

    // ─── Valores reales ───────────────────────────────────────────────────────

    public function test_api_returns_configured_phone(): void
    {
        $this->setSetting('contact.phone', '+525551234567');

        $response = $this->withTenantHeader()->getJson(route('api.v1.site-settings.index'))->assertOk();

        $this->assertEquals('+525551234567', $response->json('data.phone'));
    }

    public function test_api_returns_configured_email(): void
    {
        $this->setSetting('contact.email', 'hola@pastelerias.mx');

        $response = $this->withTenantHeader()->getJson(route('api.v1.site-settings.index'))->assertOk();

        $this->assertEquals('hola@pastelerias.mx', $response->json('data.email'));
    }

    public function test_api_returns_configured_whatsapp(): void
    {
        $this->setSetting('contact.whatsapp', '+525559876543');

        $response = $this->withTenantHeader()->getJson(route('api.v1.site-settings.index'))->assertOk();

        $this->assertEquals('+525559876543', $response->json('data.whatsapp'));
    }

    public function test_api_returns_partial_social_links_with_nulls_for_missing(): void
    {
        $this->setSetting('social.links', ['facebook' => 'https://fb.com/test', 'instagram' => null]);

        $response = $this->withTenantHeader()->getJson(route('api.v1.site-settings.index'))->assertOk();

        $social = $response->json('data.social');
        $this->assertEquals('https://fb.com/test', $social['facebook']);
        $this->assertNull($social['instagram']);
        $this->assertNull($social['tiktok']);
        $this->assertNull($social['youtube']);
        $this->assertNull($social['x']);
    }

    public function test_api_returns_visibility_flags_when_configured(): void
    {
        $this->setSetting('visibility.flags', [
            'phone'     => true,
            'whatsapp'  => true,
            'email'     => false,
            'facebook'  => false,
            'instagram' => true,
            'tiktok'    => false,
            'youtube'   => false,
            'x'         => false,
        ]);

        $response = $this->withTenantHeader()->getJson(route('api.v1.site-settings.index'))->assertOk();

        $flags = $response->json('data.visibility_flags');
        $this->assertTrue($flags['phone']);
        $this->assertTrue($flags['whatsapp']);
        $this->assertFalse($flags['email']);
        $this->assertFalse($flags['facebook']);
        $this->assertTrue($flags['instagram']);
        $this->assertFalse($flags['tiktok']);
    }

    // ─── Privacidad ───────────────────────────────────────────────────────────

    public function test_private_settings_are_not_returned(): void
    {
        $this->setSetting('contact.phone', '+525551234567', isPublic: false);

        $response = $this->withTenantHeader()->getJson(route('api.v1.site-settings.index'))->assertOk();

        $this->assertNull($response->json('data.phone'));
    }
}
