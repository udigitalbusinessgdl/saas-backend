<?php

namespace Tests;

use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected ?Tenant $tenant = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        if (app()->bound('tenant')) {
            app()->forgetInstance('tenant');
        }
        $this->tenant = null;

        parent::tearDown();
    }

    /**
     * Crea un tenant y lo bindea como tenant activo del request.
     *
     * Idempotente: si ya hay un tenant activo del test, lo retorna.
     */
    protected function setupTenant(array $attrs = []): Tenant
    {
        if ($this->tenant !== null && empty($attrs)) {
            return $this->tenant;
        }

        $this->tenant = Tenant::factory()->create($attrs);
        app()->instance('tenant', $this->tenant);

        return $this->tenant;
    }

    /**
     * Crea un User + TenantUser pivot para el tenant indicado (o el activo).
     * Si no hay tenant activo, crea uno automáticamente.
     */
    protected function tenantUser(string $role = 'admin', ?Tenant $tenant = null): User
    {
        $tenant ??= $this->tenant ?? $this->setupTenant();

        $user = User::factory()->create();

        TenantUser::create([
            'tenant_id' => $tenant->id,
            'user_id'   => $user->id,
            'role'      => $role,
        ]);

        return $user;
    }

    /**
     * Crea un super-admin (sin tenant_users).
     */
    protected function superAdminUser(): User
    {
        return User::factory()->superAdmin()->create();
    }

    /**
     * Helper para tests admin: crea tenant + user + tenant_user, fija sesión
     * con tenant_id (para que el middleware lo resuelva), y autentica.
     */
    protected function actingAsTenantUser(string $role = 'admin', ?Tenant $tenant = null): User
    {
        $tenant ??= $this->tenant ?? $this->setupTenant();
        $user = $this->tenantUser($role, $tenant);

        $this->session(['tenant_id' => $tenant->id]);
        $this->actingAs($user);

        return $user;
    }

    /**
     * Bindea otro tenant en el container (para tests cross-tenant).
     */
    protected function bindTenant(Tenant $tenant): void
    {
        app()->instance('tenant', $tenant);
        $this->tenant = $tenant;
    }

    /**
     * Devuelve un test request con el header X-Tenant-Slug. Usar para
     * hits a /api/v1/*.
     */
    protected function withTenantHeader(?Tenant $tenant = null): self
    {
        $tenant ??= $this->tenant ?? $this->setupTenant();

        return $this->withHeaders(['X-Tenant-Slug' => $tenant->slug]);
    }
}
