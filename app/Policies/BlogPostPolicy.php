<?php

namespace App\Policies;

use App\Models\BlogPost;
use App\Models\User;
use App\Policies\Concerns\AuthorizesViaTenantUser;

class BlogPostPolicy
{
    use AuthorizesViaTenantUser;

    public function viewAny(User $user): bool { return true; }
    public function view(User $user, BlogPost $post): bool { return true; }

    public function create(User $user): bool { return $this->tenantUserCan($user, 'canCreate'); }
    public function update(User $user, BlogPost $post): bool { return $this->tenantUserCan($user, 'canEdit'); }

    public function delete(User $user, BlogPost $post): bool      { return $this->tenantUserCan($user, 'canDelete'); }
    public function restore(User $user, BlogPost $post): bool     { return $this->tenantUserCan($user, 'canDelete'); }
    public function forceDelete(User $user, BlogPost $post): bool { return $this->tenantUserCan($user, 'canDelete'); }

    public function publish(User $user, BlogPost $post): bool { return $this->tenantUserCan($user, 'canPublish'); }
    public function archive(User $user, BlogPost $post): bool { return $this->tenantUserCan($user, 'canPublish'); }
}
