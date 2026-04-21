<?php

namespace App\Policies;

use App\Models\MediaAsset;
use App\Models\User;

class MediaAssetPolicy
{
    // Todos los autenticados pueden ver.
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, MediaAsset $asset): bool { return true; }

    // Editor, Admin, Owner pueden subir media.
    public function create(User $user): bool { return $user->canCreate(); }

    // Solo Admin y Owner pueden eliminar/restaurar.
    public function delete(User $user, MediaAsset $asset): bool { return $user->canDelete(); }
    public function restore(User $user, MediaAsset $asset): bool { return $user->canDelete(); }
    public function forceDelete(User $user, MediaAsset $asset): bool { return $user->canDelete(); }
}
