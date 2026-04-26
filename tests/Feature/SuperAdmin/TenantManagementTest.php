<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests CRUD super-admin sobre tenants.
 */
class TenantManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_view_tenants_index(): void
    {
        $superAdmin = $this->superAdminUser();
        Tenant::factory()->count(3)->create();

        $this->actingAs($superAdmin)
            ->get(route('super-admin.tenants.index'))
            ->assertOk()
            ->assertSee('Tenants');
    }

    public function test_non_super_admin_cannot_access_super_admin_routes(): void
    {
        $regular = $this->tenantUser('admin');

        $this->actingAs($regular)
            ->get(route('super-admin.tenants.index'))
            ->assertForbidden();
    }

    public function test_guest_cannot_access_super_admin_routes(): void
    {
        $this->get(route('super-admin.tenants.index'))
            ->assertRedirect(route('admin.login'));
    }

    private function tenantPayload(array $overrides = []): array
    {
        return array_merge([
            'slug'                => 'new-bakery',
            'name'                => 'New Bakery',
            'status'              => 'active',
            'primary_color'       => '#7c2d12',
            'accent_color'        => '#f59e0b',
            'admin_name'          => 'Default Admin',
            'admin_email'         => 'admin@new-bakery.test',
            'admin_password_mode' => 'generate',
        ], $overrides);
    }

    public function test_super_admin_can_create_tenant_with_admin(): void
    {
        $superAdmin = $this->superAdminUser();

        $response = $this->actingAs($superAdmin)
            ->post(route('super-admin.tenants.store'), $this->tenantPayload());

        $tenant = \App\Models\Tenant::where('slug', 'new-bakery')->first();
        $response->assertRedirect(route('super-admin.tenants.credentials', $tenant));

        $this->assertDatabaseHas('tenants', [
            'slug' => 'new-bakery',
            'name' => 'New Bakery',
        ]);

        // El admin user fue creado y asignado como admin del tenant.
        $admin = \App\Models\User::where('email', 'admin@new-bakery.test')->first();
        $this->assertNotNull($admin);
        $this->assertFalse($admin->is_super_admin);
        $this->assertDatabaseHas('tenant_users', [
            'tenant_id' => $tenant->id,
            'user_id'   => $admin->id,
            'role'      => 'admin',
        ]);
    }

    public function test_create_tenant_validates_slug_format(): void
    {
        $superAdmin = $this->superAdminUser();

        $this->actingAs($superAdmin)
            ->post(route('super-admin.tenants.store'), $this->tenantPayload(['slug' => 'INVALID SLUG WITH SPACES']))
            ->assertSessionHasErrors('slug');
    }

    public function test_create_tenant_validates_unique_slug(): void
    {
        Tenant::factory()->create(['slug' => 'duplicate']);
        $superAdmin = $this->superAdminUser();

        $this->actingAs($superAdmin)
            ->post(route('super-admin.tenants.store'), $this->tenantPayload(['slug' => 'duplicate']))
            ->assertSessionHasErrors('slug');
    }

    public function test_super_admin_can_update_tenant(): void
    {
        $superAdmin = $this->superAdminUser();
        $tenant     = Tenant::factory()->create(['name' => 'Old Name']);

        $this->actingAs($superAdmin)
            ->put(route('super-admin.tenants.update', $tenant), [
                'slug'          => $tenant->slug,
                'name'          => 'New Name',
                'status'        => 'active',
                'primary_color' => '#abcdef',
                'accent_color'  => '#fedcba',
            ])
            ->assertRedirect(route('super-admin.tenants.index'));

        $this->assertDatabaseHas('tenants', [
            'id'   => $tenant->id,
            'name' => 'New Name',
        ]);
    }

    public function test_super_admin_can_suspend_tenant(): void
    {
        $superAdmin = $this->superAdminUser();
        $tenant     = Tenant::factory()->create(['status' => 'active']);

        $this->actingAs($superAdmin)
            ->post(route('super-admin.tenants.suspend', $tenant))
            ->assertRedirect();

        $this->assertEquals('suspended', $tenant->fresh()->status);
    }

    public function test_super_admin_can_activate_tenant(): void
    {
        $superAdmin = $this->superAdminUser();
        $tenant     = Tenant::factory()->suspended()->create();

        $this->actingAs($superAdmin)
            ->post(route('super-admin.tenants.activate', $tenant))
            ->assertRedirect();

        $this->assertEquals('active', $tenant->fresh()->status);
    }

    public function test_super_admin_can_archive_tenant(): void
    {
        $superAdmin = $this->superAdminUser();
        $tenant     = Tenant::factory()->create();

        $this->actingAs($superAdmin)
            ->delete(route('super-admin.tenants.destroy', $tenant))
            ->assertRedirect(route('super-admin.tenants.index'));

        $this->assertSoftDeleted('tenants', ['id' => $tenant->id]);
    }

    public function test_super_admin_can_restore_archived_tenant(): void
    {
        $superAdmin = $this->superAdminUser();
        $tenant     = Tenant::factory()->create();
        $tenant->delete();

        $this->actingAs($superAdmin)
            ->post(route('super-admin.tenants.restore', $tenant->id))
            ->assertRedirect();

        $this->assertNotSoftDeleted('tenants', ['id' => $tenant->id]);
        $this->assertEquals('active', $tenant->fresh()->status);
    }
}
