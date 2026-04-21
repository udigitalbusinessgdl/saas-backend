<?php

namespace App\Policies;

use App\Models\Gallery;
use App\Models\User;

class GalleryPolicy
{
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Gallery $gallery): bool { return true; }

    public function create(User $user): bool { return $user->canCreate(); }
    public function update(User $user, Gallery $gallery): bool { return $user->canEdit(); }

    public function delete(User $user, Gallery $gallery): bool { return $user->canDelete(); }
    public function restore(User $user, Gallery $gallery): bool { return $user->canDelete(); }
    public function forceDelete(User $user, Gallery $gallery): bool { return $user->canDelete(); }

    public function publish(User $user, Gallery $gallery): bool { return $user->canPublish(); }
    public function archive(User $user, Gallery $gallery): bool { return $user->canPublish(); }

    public function manageItems(User $user, Gallery $gallery): bool { return $user->canEdit(); }
}
