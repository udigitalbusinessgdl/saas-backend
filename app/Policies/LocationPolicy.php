<?php

namespace App\Policies;

use App\Models\Location;
use App\Models\User;
use App\Policies\Concerns\AuthorizesViaTenantUser;

class LocationPolicy
{
    use AuthorizesViaTenantUser;

    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Location $location): bool { return true; }

    public function create(User $user): bool { return $this->tenantUserCan($user, 'canCreate'); }
    public function update(User $user, Location $location): bool { return $this->tenantUserCan($user, 'canEdit'); }

    public function delete(User $user, Location $location): bool { return $this->tenantUserCan($user, 'canDelete'); }

    public function publish(User $user, Location $location): bool { return $this->tenantUserCan($user, 'canPublish'); }
    public function archive(User $user, Location $location): bool { return $this->tenantUserCan($user, 'canPublish'); }
    public function restore(User $user, Location $location): bool { return $this->tenantUserCan($user, 'canDelete'); }

    /**
     * Hard delete: solo super-admin. Política MVP: tenants y su data se
     * preservan vía soft delete; la eliminación física no es flujo normal.
     */
    public function forceDelete(User $user, Location $location): bool
    {
        return $user->isSuperAdmin();
    }
}
