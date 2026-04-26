<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La regla de oro de seguridad: mientras un user nunca se haya logueado,
 * el admin puede resetear su password. Una vez que se loguea por primera
 * vez, solo el propio user puede cambiarla.
 */
class ResetPasswordRuleTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsTenant(User $user): self
    {
        return $this->withSession(['tenant_id' => $this->tenant->id])->actingAs($user);
    }

    public function test_admin_can_reset_password_when_target_never_logged_in(): void
    {
        $admin  = $this->tenantUser('admin');
        $target = $this->tenantUser('editor');

        $this->assertNull($target->first_login_at);

        $this->actingAsTenant($admin)
            ->get(route('admin.users.reset-password.form', $target))
            ->assertOk();

        $this->actingAsTenant($admin)
            ->post(route('admin.users.reset-password', $target), [
                'password_mode' => 'generate',
            ])
            ->assertRedirect(route('admin.users.credentials', $target));
    }

    public function test_admin_cannot_reset_password_when_target_already_logged_in(): void
    {
        $admin  = $this->tenantUser('admin');
        $target = $this->tenantUser('editor');

        // Simular que el target ya se logueó (asignación directa: la columna
        // no está en fillable a propósito).
        $target->first_login_at = now();
        $target->save();

        $this->actingAsTenant($admin)
            ->get(route('admin.users.reset-password.form', $target))
            ->assertForbidden();

        $this->actingAsTenant($admin)
            ->post(route('admin.users.reset-password', $target), [
                'password_mode' => 'generate',
            ])
            ->assertForbidden();
    }

    public function test_users_index_shows_pending_first_login_badge(): void
    {
        $admin   = $this->tenantUser('admin');
        $pending = $this->tenantUser('editor');

        $this->actingAsTenant($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Pendiente primer ingreso');
    }
}
