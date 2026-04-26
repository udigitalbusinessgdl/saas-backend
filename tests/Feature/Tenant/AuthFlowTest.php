<?php

namespace Tests\Feature\Tenant;

use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Tests del flujo de login multi-tenant.
 *
 * Verifica los casos definidos en docs/mvp1/tenant-identification.md §1:
 *   - super-admin → /super-admin/tenants
 *   - regular con 1 tenant_user → /admin/dashboard, tenant fijo en sesión
 *   - regular con 0 tenant_users → rechazo con error
 *   - regular con >1 tenant_users → rechazo con error (no soportado en MVP)
 *   - tenant suspendido → rechazo
 */
class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $email, string $password = 'password'): User
    {
        return User::factory()->create([
            'email'    => $email,
            'password' => Hash::make($password),
        ]);
    }

    public function test_super_admin_redirected_to_super_admin_panel(): void
    {
        $user = $this->makeUser('super@udigital.mx');
        $user->update(['is_super_admin' => true]);

        $this->post(route('admin.login.post'), [
            'email'    => 'super@udigital.mx',
            'password' => 'password',
        ])->assertRedirect(route('super-admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_tenant_admin_redirected_to_admin_dashboard(): void
    {
        $tenant = Tenant::factory()->create(['slug' => 'auth-tenant', 'status' => 'active']);
        $user   = $this->makeUser('admin@auth-tenant.mx');
        TenantUser::create([
            'tenant_id' => $tenant->id,
            'user_id'   => $user->id,
            'role'      => 'admin',
        ]);

        $this->post(route('admin.login.post'), [
            'email'    => 'admin@auth-tenant.mx',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertEquals($tenant->id, session('tenant_id'));
    }

    public function test_user_without_tenant_users_is_rejected(): void
    {
        $this->makeUser('orphan@example.com');

        $this->post(route('admin.login.post'), [
            'email'    => 'orphan@example.com',
            'password' => 'password',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_with_multiple_tenant_users_is_rejected(): void
    {
        $tenantA = Tenant::factory()->create(['slug' => 'multi-a']);
        $tenantB = Tenant::factory()->create(['slug' => 'multi-b']);
        $user    = $this->makeUser('multi@example.com');

        TenantUser::create(['tenant_id' => $tenantA->id, 'user_id' => $user->id, 'role' => 'admin']);
        TenantUser::create(['tenant_id' => $tenantB->id, 'user_id' => $user->id, 'role' => 'admin']);

        $this->post(route('admin.login.post'), [
            'email'    => 'multi@example.com',
            'password' => 'password',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_in_suspended_tenant_is_rejected(): void
    {
        $tenant = Tenant::factory()->suspended()->create(['slug' => 'susp-tenant']);
        $user   = $this->makeUser('user@susp.com');
        TenantUser::create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => 'admin']);

        $this->post(route('admin.login.post'), [
            'email'    => 'user@susp.com',
            'password' => 'password',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_invalid_credentials_rejected(): void
    {
        $this->makeUser('valid@user.com');

        $this->post(route('admin.login.post'), [
            'email'    => 'valid@user.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_throttled_after_too_many_failed_attempts(): void
    {
        $this->makeUser('throttled@user.com');

        \Illuminate\Support\Facades\RateLimiter::clear('throttled@user.com|127.0.0.1');

        // 5 intentos fallidos consecutivos
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.login.post'), [
                'email'    => 'throttled@user.com',
                'password' => 'wrong',
            ]);
        }

        // El sexto intento debe estar bloqueado por rate limit, incluso con
        // password correcto.
        $response = $this->post(route('admin.login.post'), [
            'email'    => 'throttled@user.com',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $errors = session('errors')->get('email');
        $this->assertStringContainsString('Demasiados intentos', $errors[0]);
        $this->assertGuest();
    }

    public function test_successful_login_clears_throttle(): void
    {
        $tenant = Tenant::factory()->create(['slug' => 'clear-throttle', 'status' => 'active']);
        $user   = $this->makeUser('clear@user.com');
        TenantUser::create([
            'tenant_id' => $tenant->id,
            'user_id'   => $user->id,
            'role'      => 'admin',
        ]);

        \Illuminate\Support\Facades\RateLimiter::clear('clear@user.com|127.0.0.1');

        // 3 intentos fallidos
        for ($i = 0; $i < 3; $i++) {
            $this->post(route('admin.login.post'), [
                'email'    => 'clear@user.com',
                'password' => 'wrong',
            ]);
        }

        // Ahora con password correcto: pasa
        $this->post(route('admin.login.post'), [
            'email'    => 'clear@user.com',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);

        // El throttle debe estar limpio: otro fallo posterior no cuenta los 3 previos
        $this->assertEquals(0, \Illuminate\Support\Facades\RateLimiter::attempts('clear@user.com|127.0.0.1'));
    }
}
