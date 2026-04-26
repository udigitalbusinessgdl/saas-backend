<?php

namespace App\Policies;

use App\Models\Promotion;
use App\Models\User;
use App\Policies\Concerns\AuthorizesViaTenantUser;

class PromotionPolicy
{
    use AuthorizesViaTenantUser;

    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Promotion $promotion): bool { return true; }

    public function create(User $user): bool { return $this->tenantUserCan($user, 'canCreate'); }
    public function update(User $user, Promotion $promotion): bool { return $this->tenantUserCan($user, 'canEdit'); }

    public function delete(User $user, Promotion $promotion): bool      { return $this->tenantUserCan($user, 'canDelete'); }
    public function restore(User $user, Promotion $promotion): bool     { return $this->tenantUserCan($user, 'canDelete'); }
    public function forceDelete(User $user, Promotion $promotion): bool { return $this->tenantUserCan($user, 'canDelete'); }

    public function publish(User $user, Promotion $promotion): bool { return $this->tenantUserCan($user, 'canPublish'); }
    public function archive(User $user, Promotion $promotion): bool { return $this->tenantUserCan($user, 'canPublish'); }
}
