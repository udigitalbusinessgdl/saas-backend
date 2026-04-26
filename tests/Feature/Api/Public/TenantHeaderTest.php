<?php

namespace Tests\Feature\Api\Public;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Verifica el contrato del middleware tenant.header en /api/v1/*.
 *
 * Documentado en docs/mvp1/tenant-identification.md §2.
 */
class TenantHeaderTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_without_header_returns_400(): void
    {
        // Sin tenant ni header
        $this->getJson(route('api.v1.products.index'))
            ->assertStatus(400)
            ->assertJsonPath('message', 'Missing X-Tenant-Slug header');
    }

    public function test_request_with_unknown_slug_returns_404(): void
    {
        $this->withHeaders(['X-Tenant-Slug' => 'no-existe'])
            ->getJson(route('api.v1.products.index'))
            ->assertStatus(404)
            ->assertJsonPath('message', 'Tenant not found');
    }

    public function test_request_with_suspended_tenant_returns_503(): void
    {
        $tenant = Tenant::factory()->suspended()->create(['slug' => 'suspended-tenant']);

        $this->withHeaders(['X-Tenant-Slug' => $tenant->slug])
            ->getJson(route('api.v1.products.index'))
            ->assertStatus(503)
            ->assertJsonPath('message', 'Tenant is not active');
    }

    public function test_request_with_cancelled_tenant_returns_503(): void
    {
        $tenant = Tenant::factory()->cancelled()->create(['slug' => 'cancelled-tenant']);

        $this->withHeaders(['X-Tenant-Slug' => $tenant->slug])
            ->getJson(route('api.v1.products.index'))
            ->assertStatus(503);
    }

    public function test_request_with_soft_deleted_tenant_returns_404(): void
    {
        // Tratar tenant soft-deleted como inexistente para no filtrar info.
        $tenant = Tenant::factory()->create(['slug' => 'deleted-tenant']);
        $tenant->delete();

        $this->withHeaders(['X-Tenant-Slug' => $tenant->slug])
            ->getJson(route('api.v1.products.index'))
            ->assertStatus(404);
    }

    public function test_request_with_active_tenant_succeeds(): void
    {
        $tenant = Tenant::factory()->create(['slug' => 'active-tenant']);

        $this->withHeaders(['X-Tenant-Slug' => $tenant->slug])
            ->getJson(route('api.v1.products.index'))
            ->assertOk()
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_two_tenants_see_disjoint_data(): void
    {
        $tenantA = Tenant::factory()->create(['slug' => 'a-disjoint']);
        $tenantB = Tenant::factory()->create(['slug' => 'b-disjoint']);

        // Crear data como A
        $this->bindTenant($tenantA);
        \App\Models\Product::factory()->published()->withTranslation('Producto A')->create([
            'slug' => 'producto-a-only',
            'sku'  => 'A-PROD-1',
        ]);

        // Crear data como B
        $this->bindTenant($tenantB);
        \App\Models\Product::factory()->published()->withTranslation('Producto B')->create([
            'slug' => 'producto-b-only',
            'sku'  => 'B-PROD-1',
        ]);

        // Limpia binding para que el header maneje todo
        app()->forgetInstance('tenant');
        $this->tenant = null;

        // Como tenant A → solo Producto A
        $responseA = $this->withHeaders(['X-Tenant-Slug' => 'a-disjoint'])
            ->getJson(route('api.v1.products.index'))
            ->assertOk();
        $this->assertCount(1, $responseA->json('data'));
        $this->assertEquals('producto-a-only', $responseA->json('data.0.slug'));

        // Como tenant B → solo Producto B
        $responseB = $this->withHeaders(['X-Tenant-Slug' => 'b-disjoint'])
            ->getJson(route('api.v1.products.index'))
            ->assertOk();
        $this->assertCount(1, $responseB->json('data'));
        $this->assertEquals('producto-b-only', $responseB->json('data.0.slug'));
    }
}
