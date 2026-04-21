<?php

namespace App\Policies;

use App\Models\ProductCategory;
use App\Models\User;

class ProductCategoryPolicy
{
    // Todos los autenticados pueden ver.
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, ProductCategory $category): bool { return true; }

    // Editor, Admin, Owner pueden crear y editar.
    public function create(User $user): bool { return $user->canCreate(); }
    public function update(User $user, ProductCategory $category): bool { return $user->canEdit(); }

    // Solo Admin y Owner pueden eliminar/restaurar.
    public function delete(User $user, ProductCategory $category): bool { return $user->canDelete(); }
    public function restore(User $user, ProductCategory $category): bool { return $user->canDelete(); }
    public function forceDelete(User $user, ProductCategory $category): bool { return $user->canDelete(); }

    // Solo Admin y Owner pueden publicar/archivar.
    public function publish(User $user, ProductCategory $category): bool { return $user->canPublish(); }
    public function archive(User $user, ProductCategory $category): bool { return $user->canPublish(); }
}
