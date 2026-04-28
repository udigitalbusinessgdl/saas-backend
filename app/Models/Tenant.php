<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'slug',
        'name',
        'status',
        'primary_color',
        'accent_color',
        'logo_url',
        'settings',
        'enabled_modules',
    ];

    protected function casts(): array
    {
        return [
            'settings'        => 'array',
            'enabled_modules' => 'array',
        ];
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tenant_users')
            ->withPivot('role', 'location_id')
            ->withTimestamps();
    }

    public function tenantUsers(): HasMany
    {
        return $this->hasMany(TenantUser::class);
    }

    // ─── Status helpers ───────────────────────────────────────────────────────

    public function isActive(): bool    { return $this->status === 'active'; }
    public function isSuspended(): bool { return $this->status === 'suspended'; }
    public function isCancelled(): bool { return $this->status === 'cancelled'; }

    // ─── Modules ──────────────────────────────────────────────────────────────

    /**
     * ¿Este tenant tiene acceso al módulo `$slug`?
     *
     * Los módulos en config('modules.core') siempre están habilitados (no
     * dependen de la columna). El resto se evalúa contra `enabled_modules`.
     * Un tenant con `enabled_modules` null se considera sin módulos (modo
     * seguro) — eso solo debería ocurrir si la migración de backfill no corrió.
     */
    public function hasModule(string $slug): bool
    {
        if (in_array($slug, config('modules.core', []), true)) {
            return true;
        }

        return in_array($slug, $this->enabled_modules ?? [], true);
    }

    /**
     * Lista de slugs habilitados, filtrando contra el catálogo. Útil para UI.
     */
    public function enabledModulesList(): array
    {
        $allowed = array_keys(config('modules.modules', []));

        return array_values(array_intersect($this->enabled_modules ?? [], $allowed));
    }

    /**
     * Setter sanitizado: ignora slugs desconocidos.
     */
    public function syncModules(array $slugs): void
    {
        $allowed = array_keys(config('modules.modules', []));
        $clean   = array_values(array_unique(array_intersect($slugs, $allowed)));

        $this->update(['enabled_modules' => $clean]);
    }
}
