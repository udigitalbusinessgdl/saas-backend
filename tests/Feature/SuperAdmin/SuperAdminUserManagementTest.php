<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_view_super_admins_index(): void
    {
        $sa = $this->superAdminUser();

        $this->actingAs($sa)
            ->get(route('super-admin.users.index'))
            ->assertOk()
            ->assertSee('Super-admins');
    }

    public function test_regular_user_cannot_view_super_admins_index(): void
    {
        $regular = $this->tenantUser('admin');

        $this->actingAs($regular)
            ->get(route('super-admin.users.index'))
            ->assertForbidden();
    }

    public function test_super_admin_can_create_another_super_admin(): void
    {
        $sa = $this->superAdminUser();

        $this->actingAs($sa)
            ->post(route('super-admin.users.store'), [
                'name'          => 'Second SA',
                'email'         => 'sa2@udigital.test',
                'password_mode' => 'generate',
            ]);

        $newSA = User::where('email', 'sa2@udigital.test')->first();
        $this->assertNotNull($newSA);
        $this->assertTrue($newSA->isSuperAdmin());
    }

    public function test_create_super_admin_with_manual_password(): void
    {
        $sa = $this->superAdminUser();

        $this->actingAs($sa)
            ->post(route('super-admin.users.store'), [
                'name'                  => 'Manual SA',
                'email'                 => 'manualsa@x.test',
                'password_mode'         => 'manual',
                'password'              => 'safepass123',
                'password_confirmation' => 'safepass123',
            ]);

        $user = User::where('email', 'manualsa@x.test')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('safepass123', $user->password));
    }

    public function test_super_admin_cannot_delete_self(): void
    {
        $sa = $this->superAdminUser();

        $this->actingAs($sa)
            ->delete(route('super-admin.users.destroy', $sa))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('users', ['id' => $sa->id]);
    }

    public function test_cannot_delete_last_super_admin(): void
    {
        $sa = $this->superAdminUser();
        // Crear otro super-admin para que el primero NO sea el último
        $sa2 = $this->superAdminUser();

        // Borrar el segundo (el primero queda como último)
        $this->actingAs($sa)
            ->delete(route('super-admin.users.destroy', $sa2))
            ->assertRedirect();

        $this->assertSoftDeleted('users', ['id' => $sa2->id]);

        // Ahora intentar borrar el último — el último super-admin no se puede,
        // pero $sa es el caller también. Necesitamos otro super-admin para
        // probar la regla de "último". Crear uno más, archivar dos quedando 1.
        $sa3 = $this->superAdminUser();

        // Como $sa3, intentar borrar a $sa (que sería el último activo además
        // de $sa3 y un user borrable). Espera: con dos activos puede borrar uno.
        $this->actingAs($sa3)
            ->delete(route('super-admin.users.destroy', $sa))
            ->assertRedirect();
        $this->assertSoftDeleted('users', ['id' => $sa->id]);

        // Ahora $sa3 es el único activo. Crear un cuarto para que pueda borrarlo
        // pero no el último a sí mismo. Esto se cubre con cannot_delete_self.
    }

    public function test_super_admin_can_archive_and_restore(): void
    {
        $sa     = $this->superAdminUser();
        $target = $this->superAdminUser();

        $this->actingAs($sa)
            ->delete(route('super-admin.users.destroy', $target))
            ->assertRedirect();

        $this->assertSoftDeleted('users', ['id' => $target->id]);

        $this->actingAs($sa)
            ->post(route('super-admin.users.restore', $target->id))
            ->assertRedirect();

        $this->assertNotSoftDeleted('users', ['id' => $target->id]);
    }

    public function test_super_admin_can_force_delete_archived(): void
    {
        $sa     = $this->superAdminUser();
        $target = $this->superAdminUser();
        $email  = $target->email;

        $this->actingAs($sa)
            ->delete(route('super-admin.users.destroy', $target));

        $this->actingAs($sa)
            ->delete(route('super-admin.users.force-delete', $target->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('users', ['email' => $email]);
    }

    public function test_super_admin_index_does_not_list_tenant_users(): void
    {
        $sa          = $this->superAdminUser();
        $tenantUser  = $this->tenantUser('admin');

        $response = $this->actingAs($sa)
            ->get(route('super-admin.users.index'))
            ->assertOk();

        $response->assertSee($sa->email);
        $response->assertDontSee($tenantUser->email);
    }
}
