<?php

namespace Tests\Feature\Tenant;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Promotion;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests críticos de aislamiento cross-tenant.
 *
 * Verifican que la primera línea de defensa (BelongsToTenant + TenantScope)
 * funciona: data de tenant A no debe ser visible cuando se opera como tenant B.
 *
 * Estos tests son la garantía ejecutable del modelo de seguridad.
 * Cualquier regresión aquí es un leak cross-tenant en producción.
 */
class IsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_query_with_tenant_only_returns_own_data(): void
    {
        $tenantA = $this->setupTenant(['slug' => 'tenant-a', 'name' => 'A']);
        $admin   = $this->tenantUser('admin', $tenantA);
        Product::factory()->count(3)->create();

        $tenantB = Tenant::factory()->create(['slug' => 'tenant-b', 'name' => 'B']);
        $this->bindTenant($tenantB);
        Product::factory()->count(2)->create();

        // Operando como tenant B: solo ve sus 2 productos
        $this->bindTenant($tenantB);
        $this->assertEquals(2, Product::count());

        // Switchamos a tenant A: ve 3
        $this->bindTenant($tenantA);
        $this->assertEquals(3, Product::count());
    }

    public function test_query_without_tenant_context_returns_no_filter(): void
    {
        // Crear data en dos tenants distintos
        $tenantA = $this->setupTenant(['slug' => 'a-test']);
        Product::factory()->count(2)->create();

        $tenantB = Tenant::factory()->create(['slug' => 'b-test']);
        $this->bindTenant($tenantB);
        Product::factory()->count(3)->create();

        // Sin tenant en contexto: el scope es no-op (defensa vive en middleware)
        app()->forgetInstance('tenant');
        $this->tenant = null;

        $this->assertEquals(5, Product::count(),
            'Sin tenant bound, el scope NO debe filtrar — la defensa vive en middleware');
    }

    public function test_withoutGlobalScope_bypasses_tenant_filter_explicitly(): void
    {
        $tenantA = $this->setupTenant(['slug' => 'a-bypass']);
        Product::factory()->count(2)->create();

        $tenantB = Tenant::factory()->create(['slug' => 'b-bypass']);
        $this->bindTenant($tenantB);
        Product::factory()->count(3)->create();

        // bound a tenant B: scope filtra a 3
        $this->assertEquals(3, Product::count());

        // bypass explícito: ve los 5
        $this->assertEquals(5, Product::withoutGlobalScope(TenantScope::class)->count());
    }

    public function test_creating_model_autofills_tenant_id_from_context(): void
    {
        $tenant = $this->setupTenant();

        $product = Product::create([
            'slug'   => 'autofill-test',
            'sku'    => 'AF-001',
            'status' => 'draft',
        ]);

        $this->assertEquals($tenant->id, $product->tenant_id);
    }

    public function test_creating_model_without_tenant_context_fails(): void
    {
        // No bindeamos tenant
        $this->expectException(\Illuminate\Database\QueryException::class);

        Product::create([
            'slug'   => 'no-tenant',
            'sku'    => 'NT-001',
            'status' => 'draft',
            // tenant_id NO se setea ni manualmente ni por observer (no hay context)
        ]);
    }

    public function test_explicit_tenant_id_via_attribute_overrides_observer(): void
    {
        $tenantA = $this->setupTenant(['slug' => 'a-explicit']);
        $tenantB = Tenant::factory()->create(['slug' => 'b-explicit']);

        // Bindeado a tenant A, pero seteando tenant_id explícitamente vía
        // attribute assignment (no via mass assignment, ya que tenant_id no
        // está en $fillable por seguridad — services/super-admin lo setean
        // directamente cuando necesitan operar cross-tenant).
        $product = new Product([
            'slug'   => 'forced-tenant-b',
            'sku'    => 'FB-001',
            'status' => 'draft',
        ]);
        $product->tenant_id = $tenantB->id;
        $product->save();

        $this->assertEquals($tenantB->id, $product->tenant_id);
    }

    public function test_unique_slug_is_compound_with_tenant(): void
    {
        $tenantA = $this->setupTenant(['slug' => 'a-uniq']);
        Product::create([
            'slug'   => 'shared-slug',
            'sku'    => 'A-001',
            'status' => 'draft',
        ]);

        // Mismo slug en otro tenant es válido
        $tenantB = Tenant::factory()->create(['slug' => 'b-uniq']);
        $this->bindTenant($tenantB);

        $product = Product::create([
            'slug'   => 'shared-slug',
            'sku'    => 'B-001',
            'status' => 'draft',
        ]);

        $this->assertNotNull($product->id);
    }

    public function test_categories_isolated_across_tenants(): void
    {
        $tenantA = $this->setupTenant(['slug' => 'cat-a']);
        ProductCategory::factory()->count(4)->create();

        $tenantB = Tenant::factory()->create(['slug' => 'cat-b']);
        $this->bindTenant($tenantB);

        $this->assertEquals(0, ProductCategory::count(),
            'Tenant B no debe ver categorías de tenant A');
    }

    public function test_promotions_isolated_across_tenants(): void
    {
        $tenantA = $this->setupTenant(['slug' => 'prom-a']);
        $admin   = $this->tenantUser('admin', $tenantA);
        Promotion::create([
            'slug'       => 'promo-a',
            'priority'   => 0,
            'status'     => 'published',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $tenantB = Tenant::factory()->create(['slug' => 'prom-b']);
        $this->bindTenant($tenantB);

        $this->assertEquals(0, Promotion::count());
    }
}
