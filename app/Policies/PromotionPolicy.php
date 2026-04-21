<?php

namespace App\Policies;

use App\Models\Promotion;
use App\Models\User;

class PromotionPolicy
{
    // Todos los autenticados pueden ver.
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Promotion $promotion): bool { return true; }

    // Editor, Admin, Owner pueden crear y editar.
    public function create(User $user): bool { return $user->canCreate(); }
    public function update(User $user, Promotion $promotion): bool { return $user->canEdit(); }

    // Solo Admin y Owner pueden eliminar/restaurar.
    public function delete(User $user, Promotion $promotion): bool { return $user->canDelete(); }
    public function restore(User $user, Promotion $promotion): bool { return $user->canDelete(); }
    public function forceDelete(User $user, Promotion $promotion): bool { return $user->canDelete(); }

    // Solo Admin y Owner pueden publicar/archivar.
    public function publish(User $user, Promotion $promotion): bool { return $user->canPublish(); }
    public function archive(User $user, Promotion $promotion): bool { return $user->canPublish(); }
}
