<?php

namespace App\Policies;

use App\Models\Collaborator;
use App\Models\User;
use App\Policies\Concerns\AuthorizesViaTenantUser;

class CollaboratorPolicy
{
    use AuthorizesViaTenantUser;

    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Collaborator $collaborator): bool { return true; }

    public function create(User $user): bool { return $this->tenantUserCan($user, 'canCreate'); }
    public function update(User $user, Collaborator $collaborator): bool { return $this->tenantUserCan($user, 'canEdit'); }

    public function delete(User $user, Collaborator $collaborator): bool      { return $this->tenantUserCan($user, 'canDelete'); }
    public function restore(User $user, Collaborator $collaborator): bool     { return $this->tenantUserCan($user, 'canDelete'); }
    public function forceDelete(User $user, Collaborator $collaborator): bool { return $this->tenantUserCan($user, 'canDelete'); }

    public function publish(User $user, Collaborator $collaborator): bool { return $this->tenantUserCan($user, 'canPublish'); }
    public function archive(User $user, Collaborator $collaborator): bool { return $this->tenantUserCan($user, 'canPublish'); }
}
