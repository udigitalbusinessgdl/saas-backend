<?php

namespace App\Policies\Concerns;

use App\Models\User;

/**
 * Trait helper para policies multi-tenant.
 *
 * Centraliza el lookup del tenant_users del request, con bypass automático
 * para super-admins (que no se registran en tenant_users).
 *
 * Uso típico:
 *   public function create(User $user): bool {
 *       return $this->tenantUserCan($user, 'canCreate');
 *   }
 */
trait AuthorizesViaTenantUser
{
    /**
     * Resuelve si el user puede ejecutar un método de capability del TenantUser
     * (canCreate, canEdit, canPublish, canDelete).
     *
     * Super-admins siempre pasan: durante impersonación están operando en el
     * contexto del tenant, pero como gestores cross-tenant tienen permiso
     * total dentro del tenant impersonado.
     *
     * Si no hay tenant_users del user en el tenant activo (caso anómalo), niega.
     */
    protected function tenantUserCan(User $user, string $capability): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $tenantUser = $user->currentTenantUser();

        if (! $tenantUser) {
            return false;
        }

        return $tenantUser->{$capability}();
    }
}
