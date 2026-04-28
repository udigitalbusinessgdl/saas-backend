<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\User;

/**
 * Solo owner / admin del tenant pueden gestionar leads. Editor y viewer
 * no — los leads contienen datos personales del cliente.
 */
class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isManager($user);
    }

    public function view(User $user, Lead $lead): bool
    {
        return $this->isManager($user);
    }

    public function update(User $user, Lead $lead): bool
    {
        return $this->isManager($user);
    }

    public function delete(User $user, Lead $lead): bool
    {
        return $this->isManager($user);
    }

    private function isManager(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $role = $user->currentTenantUser()?->role;

        return $role === UserRole::Owner || $role === UserRole::Admin;
    }
}
