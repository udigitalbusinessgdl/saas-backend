<?php

namespace Tests\Feature\Admin;

use App\Models\Location;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsTenant(User $user): self
    {
        return $this->withSession(['tenant_id' => $this->tenant->id])->actingAs($user);
    }

    private function makeLocation(?Tenant $tenant = null): Location
    {
        $tenant ??= $this->tenant ?? $this->setupTenant();

        $oldTenant = app()->bound('tenant') ? app('tenant') : null;
        app()->instance('tenant', $tenant);

        $loc = Location::create([
            'slug'         => 'loc-' . uniqid(),
            'address'      => 'Test 123',
            'country_code' => 'MX',
            'status'       => 'published',
            'sort_order'   => 0,
        ]);

        if ($oldTenant) {
            app()->instance('tenant', $oldTenant);
        }

        return $loc;
    }

    // ─── Acceso al módulo ────────────────────────────────────────────────────

    public function test_admin_can_view_users_index(): void
    {
        $admin = $this->tenantUser('admin');

        $this->actingAsTenant($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Usuarios');
    }

    public function test_owner_can_view_users_index(): void
    {
        $owner = $this->tenantUser('owner');

        $this->actingAsTenant($owner)
            ->get(route('admin.users.index'))
            ->assertOk();
    }

    public function test_editor_cannot_view_users_index(): void
    {
        $editor = $this->tenantUser('editor');

        $this->actingAsTenant($editor)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_viewer_cannot_view_users_index(): void
    {
        $viewer = $this->tenantUser('viewer');

        $this->actingAsTenant($viewer)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    // ─── Crear usuarios ──────────────────────────────────────────────────────

    public function test_admin_can_create_user_with_generate_password(): void
    {
        $admin = $this->tenantUser('admin');

        $response = $this->actingAsTenant($admin)
            ->post(route('admin.users.store'), [
                'name'          => 'Editor Pérez',
                'email'         => 'editor@x.com',
                'role'          => 'editor',
                'password_mode' => 'generate',
            ]);

        $user = User::where('email', 'editor@x.com')->first();
        $this->assertNotNull($user);
        $response->assertRedirect(route('admin.users.credentials', $user));

        $this->assertDatabaseHas('tenant_users', [
            'tenant_id' => $this->tenant->id,
            'user_id'   => $user->id,
            'role'      => 'editor',
        ]);
    }

    public function test_admin_can_create_user_with_manual_password(): void
    {
        $admin = $this->tenantUser('admin');

        $this->actingAsTenant($admin)
            ->post(route('admin.users.store'), [
                'name'                  => 'Manual',
                'email'                 => 'manual@x.com',
                'role'                  => 'editor',
                'password_mode'         => 'manual',
                'password'              => 'manualpass123',
                'password_confirmation' => 'manualpass123',
            ]);

        $user = User::where('email', 'manual@x.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue(\Hash::check('manualpass123', $user->password));
    }

    public function test_admin_cannot_create_owner(): void
    {
        $admin = $this->tenantUser('admin');

        $this->actingAsTenant($admin)
            ->post(route('admin.users.store'), [
                'name'          => 'Wannabe Owner',
                'email'         => 'wannabe@x.com',
                'role'          => 'owner',
                'password_mode' => 'generate',
            ])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'wannabe@x.com']);
    }

    public function test_owner_can_create_owner(): void
    {
        $owner = $this->tenantUser('owner');

        $this->actingAsTenant($owner)
            ->post(route('admin.users.store'), [
                'name'          => 'Second Owner',
                'email'         => 'owner2@x.com',
                'role'          => 'owner',
                'password_mode' => 'generate',
            ]);

        $this->assertDatabaseHas('tenant_users', [
            'tenant_id' => $this->tenant->id,
            'user_id'   => User::where('email', 'owner2@x.com')->first()->id,
            'role'      => 'owner',
        ]);
    }

    public function test_cannot_create_location_admin_without_location_id(): void
    {
        $admin = $this->tenantUser('admin');
        $this->makeLocation();   // hay sucursales en el tenant

        $this->actingAsTenant($admin)
            ->post(route('admin.users.store'), [
                'name'          => 'LocAdmin Sin Sucursal',
                'email'         => 'la@x.com',
                'role'          => 'location_admin',
                'password_mode' => 'generate',
            ])
            ->assertSessionHasErrors('location_id');
    }

    public function test_cannot_create_location_admin_with_location_of_other_tenant(): void
    {
        $admin       = $this->tenantUser('admin');
        $otherTenant = Tenant::factory()->create(['slug' => 'other-tenant']);
        $otherLoc    = $this->makeLocation($otherTenant);
        $this->bindTenant($this->tenant);   // re-bind

        $this->actingAsTenant($admin)
            ->post(route('admin.users.store'), [
                'name'          => 'LocAdmin Wrong Tenant',
                'email'         => 'wrong@x.com',
                'role'          => 'location_admin',
                'location_id'   => $otherLoc->id,
                'password_mode' => 'generate',
            ])
            ->assertSessionHasErrors('location_id');
    }

    public function test_creating_location_admin_with_valid_location_succeeds(): void
    {
        $admin = $this->tenantUser('admin');
        $loc   = $this->makeLocation();

        $this->actingAsTenant($admin)
            ->post(route('admin.users.store'), [
                'name'          => 'Encargado',
                'email'         => 'enc@x.com',
                'role'          => 'location_admin',
                'location_id'   => $loc->id,
                'password_mode' => 'generate',
            ]);

        $user = User::where('email', 'enc@x.com')->first();
        $this->assertDatabaseHas('tenant_users', [
            'user_id'     => $user->id,
            'role'        => 'location_admin',
            'location_id' => $loc->id,
        ]);
    }

    // ─── Editar usuarios ─────────────────────────────────────────────────────

    public function test_admin_can_edit_user_in_same_tenant(): void
    {
        $admin  = $this->tenantUser('admin');
        $target = $this->tenantUser('editor');

        $this->actingAsTenant($admin)
            ->put(route('admin.users.update', $target), [
                'name'  => 'Editor Actualizado',
                'email' => $target->email,
                'role'  => 'editor',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertEquals('Editor Actualizado', $target->fresh()->name);
    }

    public function test_admin_cannot_edit_user_of_other_tenant(): void
    {
        $admin       = $this->tenantUser('admin');
        $otherTenant = Tenant::factory()->create(['slug' => 'other-edit']);
        $otherUser   = $this->tenantUser('editor', $otherTenant);

        $this->bindTenant($this->tenant);

        $this->actingAsTenant($admin)
            ->put(route('admin.users.update', $otherUser), [
                'name'  => 'Hack',
                'email' => $otherUser->email,
                'role'  => 'editor',
            ])
            ->assertForbidden();
    }

    public function test_user_cannot_edit_themselves_via_users_module(): void
    {
        $admin = $this->tenantUser('admin');

        $this->actingAsTenant($admin)
            ->get(route('admin.users.edit', $admin))
            ->assertForbidden();
    }

    // ─── Eliminar / last-owner protection ────────────────────────────────────

    public function test_cannot_delete_self(): void
    {
        $admin = $this->tenantUser('admin');

        $this->actingAsTenant($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertForbidden();
    }

    public function test_cannot_delete_last_owner_of_tenant(): void
    {
        $owner       = $this->tenantUser('owner');
        $otherAdmin  = $this->tenantUser('admin');

        $this->actingAsTenant($otherAdmin)
            ->delete(route('admin.users.destroy', $owner))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('tenant_users', [
            'user_id' => $owner->id,
            'role'    => 'owner',
        ]);
    }

    public function test_can_delete_owner_when_another_owner_exists(): void
    {
        $owner1 = $this->tenantUser('owner');
        $owner2 = $this->tenantUser('owner');

        $this->actingAsTenant($owner1)
            ->delete(route('admin.users.destroy', $owner2))
            ->assertRedirect(route('admin.users.index'));

        $this->assertSoftDeleted('users', ['id' => $owner2->id]);
        $this->assertDatabaseMissing('tenant_users', [
            'tenant_id' => $this->tenant->id,
            'user_id'   => $owner2->id,
        ]);
    }

    public function test_delete_user_soft_deletes_user_and_hard_deletes_pivot(): void
    {
        $admin  = $this->tenantUser('admin');
        $target = $this->tenantUser('editor');

        $this->actingAsTenant($admin)
            ->delete(route('admin.users.destroy', $target))
            ->assertRedirect(route('admin.users.index'));

        $this->assertSoftDeleted('users', ['id' => $target->id]);
        $this->assertDatabaseMissing('tenant_users', [
            'tenant_id' => $this->tenant->id,
            'user_id'   => $target->id,
        ]);
    }

    // ─── Cross-tenant isolation ──────────────────────────────────────────────

    public function test_users_index_only_shows_users_of_current_tenant(): void
    {
        $admin = $this->tenantUser('admin');

        $otherTenant = Tenant::factory()->create(['slug' => 'iso-other']);
        $otherUser   = $this->tenantUser('admin', $otherTenant);

        $this->bindTenant($this->tenant);

        $response = $this->actingAsTenant($admin)
            ->get(route('admin.users.index'))
            ->assertOk();

        $response->assertSee($admin->email);
        $response->assertDontSee($otherUser->email);
    }
}
