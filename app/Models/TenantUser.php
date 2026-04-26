<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pivote user ↔ tenant con rol y, opcionalmente, location asignada.
 *
 * NOTA: super-admins NO se registran aquí. Su flag está en `users.is_super_admin`.
 *
 * No usa BelongsToTenant trait porque:
 *   - Cuando un usuario hace login, hay que buscar sus rows ANTES de saber qué
 *     tenant fijar. Si el global scope filtrara por tenant, el lookup fallaría.
 *   - El super-admin gestiona tenant_users cross-tenant desde super-admin UI.
 *
 * El control de acceso a esta tabla vive en policies y en rutas de super-admin.
 */
class TenantUser extends Model
{
    protected $fillable = [
        'tenant_id',
        'user_id',
        'role',
        'location_id',
    ];

    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
        ];
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    // ─── Capability checks ────────────────────────────────────────────────────

    public function isOwner(): bool         { return $this->role === UserRole::Owner; }
    public function isAdmin(): bool         { return $this->role === UserRole::Admin; }
    public function isEditor(): bool        { return $this->role === UserRole::Editor; }
    public function isViewer(): bool        { return $this->role === UserRole::Viewer; }
    public function isLocationAdmin(): bool { return $this->role === UserRole::LocationAdmin; }

    public function canPublish(): bool { return $this->role->canPublish(); }
    public function canCreate(): bool  { return $this->role->canCreate(); }
    public function canEdit(): bool    { return $this->role->canEdit(); }
    public function canDelete(): bool  { return $this->role->canDelete(); }

    /**
     * Solo owner y admin pueden gestionar users (crear, editar, eliminar otros
     * users del tenant). Editor, viewer y location_admin no ven el módulo.
     */
    public function canManageUsers(): bool
    {
        return in_array($this->role, [UserRole::Owner, UserRole::Admin], strict: true);
    }
}
