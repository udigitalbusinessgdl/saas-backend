<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isManager($user);
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return $this->isManager($user);
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return $this->isManager($user);
    }

    public function delete(User $user, Appointment $appointment): bool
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
