<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests del flujo de impersonación super-admin.
 */
class ImpersonationTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_enter_impersonation(): void
    {
        $superAdmin = $this->superAdminUser();
        $tenant     = Tenant::factory()->create(['slug' => 'imp-target']);

        $this->actingAs($superAdmin)
            ->post(route('super-admin.impersonation.enter', $tenant))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertEquals($tenant->id, session('impersonating_tenant_id'));
    }

    public function test_cannot_impersonate_suspended_tenant(): void
    {
        $superAdmin = $this->superAdminUser();
        $tenant     = Tenant::factory()->suspended()->create(['slug' => 'imp-susp']);

        $this->actingAs($superAdmin)
            ->post(route('super-admin.impersonation.enter', $tenant))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNull(session('impersonating_tenant_id'));
    }

    public function test_super_admin_can_exit_impersonation(): void
    {
        $superAdmin = $this->superAdminUser();

        $this->actingAs($superAdmin)
            ->withSession(['impersonating_tenant_id' => 1])
            ->post(route('super-admin.impersonation.exit'))
            ->assertRedirect(route('super-admin.tenants.index'));

        $this->assertNull(session('impersonating_tenant_id'));
    }

    public function test_regular_user_cannot_enter_impersonation(): void
    {
        $regular = $this->tenantUser('admin');
        $other   = Tenant::factory()->create(['slug' => 'forbidden']);

        $this->actingAs($regular)
            ->post(route('super-admin.impersonation.enter', $other))
            ->assertForbidden();
    }
}
