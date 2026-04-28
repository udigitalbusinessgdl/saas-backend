<?php

namespace Tests\Feature\Api;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Verifica que el middleware `module:slug` también gatea la API pública
 * (el sitio React no debe poder consumir endpoints de módulos que el
 * tenant deshabilitó en su admin).
 */
class ModuleGatingApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_api_returns_404_when_tenant_lacks_module(): void
    {
        Tenant::factory()->withModules([])->create(['slug' => 'no-products']);

        $this->withHeaders(['X-Tenant-Slug' => 'no-products', 'Accept' => 'application/json'])
             ->get('/api/v1/products')
             ->assertNotFound()
             ->assertJsonPath('message', 'Not found');
    }

    public function test_public_api_returns_ok_when_tenant_has_module(): void
    {
        Tenant::factory()->withModules(['products'])->create(['slug' => 'has-products']);

        $this->withHeaders(['X-Tenant-Slug' => 'has-products', 'Accept' => 'application/json'])
             ->get('/api/v1/products')
             ->assertOk();
    }
}
