<?php

namespace App\Policies;

use App\Models\User;

/**
 * Policy para el módulo de user management en /admin/users/*.
 *
 * Reglas:
 *   - Super-admin pasa todo (puede operar vía impersonación).
 *   - Tenant: solo owner y admin pueden gestionar users.
 *   - Edit/Delete sobre uno mismo NO se permite acá (usar ProfileController).
 *   - resetPassword solo si el target NUNCA se logueó (first_login_at IS NULL).
 *   - Last-owner protection vive en UserManagementService (defensa final).
 *
 * Para super-admins gestionados desde /super-admin/users/* hay checks inline
 * en SuperAdmin\UserController (es siempre "caller is super_admin").
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->currentTenantUser()?->canManageUsers();
    }

    public function view(User $user, User $target): bool
    {
        return $user->isSuperAdmin() || (
            $user->currentTenantUser()?->canManageUsers()
            && $this->sameTenant($user, $target)
        );
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->currentTenantUser()?->canManageUsers();
    }

    public function update(User $user, User $target): bool
    {
        if ($user->id === $target->id) {
            return false;   // self-edit pasa por ProfileController
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->currentTenantUser()?->canManageUsers()
            && $this->sameTenant($user, $target);
    }

    public function delete(User $user, User $target): bool
    {
        if ($user->id === $target->id) {
            return false;   // no auto-borrado
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->currentTenantUser()?->canManageUsers()
            && $this->sameTenant($user, $target);
    }

    /**
     * Reset password — regla de oro: solo si el target NUNCA se logueó.
     */
    public function resetPassword(User $user, User $target): bool
    {
        if ($target->hasLoggedIn()) {
            return false;
        }

        return $this->update($user, $target);
    }

    /**
     * Verifica que ambos pertenezcan al mismo tenant activo.
     */
    private function sameTenant(User $caller, User $target): bool
    {
        if (! app()->bound('tenant')) {
            return false;
        }

        $tenantId = app('tenant')->id;

        return $caller->tenantUsers()->where('tenant_id', $tenantId)->exists()
            && $target->tenantUsers()->where('tenant_id', $tenantId)->exists();
    }
}
