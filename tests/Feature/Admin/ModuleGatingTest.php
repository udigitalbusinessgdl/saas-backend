<?php

namespace Tests\Feature\Admin;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Verifica que el middleware `module:slug` bloquea con 404 las rutas admin
 * cuando el tenant no tiene el módulo habilitado, y permite el paso cuando
 * sí lo tiene.
 */
class ModuleGatingTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_without_module_gets_404_on_admin_route(): void
    {
        $tenant = Tenant::factory()->withModules([])->create();
        $this->actingAsTenantUser('admin', $tenant);

        $this->get(route('admin.orders.index'))->assertNotFound();
        $this->get(route('admin.categories.index'))->assertNotFound();
        $this->get(route('admin.products.index'))->assertNotFound();
    }

    public function test_dashboard_remains_accessible_even_with_no_modules(): void
    {
        // Dashboard es core — nunca debe bloquearse por módulos.
        $tenant = Tenant::factory()->withModules([])->create();
        $this->actingAsTenantUser('admin', $tenant);

        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_tenant_with_module_can_access_admin_route(): void
    {
        $tenant = Tenant::factory()->withModules(['categories'])->create();
        $this->actingAsTenantUser('admin', $tenant);

        $this->get(route('admin.categories.index'))->assertOk();
    }
}
