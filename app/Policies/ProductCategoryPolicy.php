<?php

namespace App\Policies;

use App\Models\ProductCategory;
use App\Models\User;
use App\Policies\Concerns\AuthorizesViaTenantUser;

class ProductCategoryPolicy
{
    use AuthorizesViaTenantUser;

    public function viewAny(User $user): bool { return true; }
    public function view(User $user, ProductCategory $category): bool { return true; }

    public function create(User $user): bool { return $this->tenantUserCan($user, 'canCreate'); }
    public function update(User $user, ProductCategory $category): bool { return $this->tenantUserCan($user, 'canEdit'); }

    public function delete(User $user, ProductCategory $category): bool      { return $this->tenantUserCan($user, 'canDelete'); }
    public function restore(User $user, ProductCategory $category): bool     { return $this->tenantUserCan($user, 'canDelete'); }
    public function forceDelete(User $user, ProductCategory $category): bool { return $this->tenantUserCan($user, 'canDelete'); }

    public function publish(User $user, ProductCategory $category): bool { return $this->tenantUserCan($user, 'canPublish'); }
    public function archive(User $user, ProductCategory $category): bool { return $this->tenantUserCan($user, 'canPublish'); }
}
