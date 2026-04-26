<?php

namespace App\Policies;

use App\Models\MediaAsset;
use App\Models\User;
use App\Policies\Concerns\AuthorizesViaTenantUser;

class MediaAssetPolicy
{
    use AuthorizesViaTenantUser;

    public function viewAny(User $user): bool { return true; }
    public function view(User $user, MediaAsset $asset): bool { return true; }

    public function create(User $user): bool { return $this->tenantUserCan($user, 'canCreate'); }

    public function delete(User $user, MediaAsset $asset): bool      { return $this->tenantUserCan($user, 'canDelete'); }
    public function restore(User $user, MediaAsset $asset): bool     { return $this->tenantUserCan($user, 'canDelete'); }
    public function forceDelete(User $user, MediaAsset $asset): bool { return $this->tenantUserCan($user, 'canDelete'); }
}
