<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;
use App\Policies\Concerns\AuthorizesViaTenantUser;

class ProductPolicy
{
    use AuthorizesViaTenantUser;

    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Product $product): bool { return true; }

    public function create(User $user): bool { return $this->tenantUserCan($user, 'canCreate'); }
    public function update(User $user, Product $product): bool { return $this->tenantUserCan($user, 'canEdit'); }

    public function delete(User $user, Product $product): bool      { return $this->tenantUserCan($user, 'canDelete'); }
    public function restore(User $user, Product $product): bool     { return $this->tenantUserCan($user, 'canDelete'); }
    public function forceDelete(User $user, Product $product): bool { return $this->tenantUserCan($user, 'canDelete'); }

    public function publish(User $user, Product $product): bool { return $this->tenantUserCan($user, 'canPublish'); }
    public function archive(User $user, Product $product): bool { return $this->tenantUserCan($user, 'canPublish'); }
}
