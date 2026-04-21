<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'role'              => UserRole::class,
        ];
    }

    public function isOwner(): bool
    {
        return $this->role === UserRole::Owner;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isEditor(): bool
    {
        return $this->role === UserRole::Editor;
    }

    public function isViewer(): bool
    {
        return $this->role === UserRole::Viewer;
    }

    public function canPublish(): bool
    {
        return $this->role->canPublish();
    }

    /** Editor, Admin y Owner pueden crear contenido. Viewer no. */
    public function canCreate(): bool
    {
        return $this->role !== UserRole::Viewer;
    }

    /** Editor, Admin y Owner pueden editar contenido. Viewer no. */
    public function canEdit(): bool
    {
        return $this->role !== UserRole::Viewer;
    }

    /** Solo Owner y Admin pueden eliminar (soft delete) o restaurar. */
    public function canDelete(): bool
    {
        return match ($this->role) {
            UserRole::Owner, UserRole::Admin => true,
            default                          => false,
        };
    }
}
