<?php

namespace App\Models;

use App\Mail\PasswordResetMail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Mail;

#[Fillable(['name', 'email', 'password', 'is_super_admin', 'created_by'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected function casts(): array
    {
        return [
            'email_verified_at'   => 'datetime',
            'password'            => 'hashed',
            'is_super_admin'      => 'boolean',
            'first_login_at'      => 'datetime',
            'last_login_at'       => 'datetime',
            'password_changed_at' => 'datetime',
        ];
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function tenantUsers(): HasMany
    {
        return $this->hasMany(TenantUser::class);
    }

    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'tenant_users')
            ->withPivot('role', 'location_id')
            ->withTimestamps();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ─── Identity ─────────────────────────────────────────────────────────────

    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin;
    }

    /**
     * Devuelve el TenantUser asociado al tenant activo del request, o null si
     * el usuario no pertenece a ese tenant.
     */
    public function currentTenantUser(): ?TenantUser
    {
        if (! app()->bound('tenant')) {
            return null;
        }

        $tenant = app('tenant');

        return $this->tenantUsers()
            ->where('tenant_id', $tenant->id)
            ->first();
    }

    // ─── Login state helpers ──────────────────────────────────────────────────

    public function hasLoggedIn(): bool
    {
        return $this->first_login_at !== null;
    }

    /**
     * Marca el primer login (idempotente: no sobrescribe si ya está set).
     * Siempre actualiza last_login_at.
     *
     * Usa asignación directa (no mass assignment): first_login_at /
     * last_login_at NO están en fillable a propósito — solo el sistema
     * los toca, nunca un user-controlled input.
     */
    public function recordLogin(): void
    {
        $now = now();

        if ($this->first_login_at === null) {
            $this->first_login_at = $now;
        }

        $this->last_login_at = $now;
        $this->save();
    }

    /**
     * El user debe ser sugerido a cambiar su password inicial cuando ya entró
     * pero nunca cambió la password que el admin le asignó.
     */
    public function shouldSuggestInitialPasswordChange(): bool
    {
        return $this->first_login_at !== null && $this->password_changed_at === null;
    }

    /**
     * Override del notification default de Laravel: envía nuestro Mailable
     * propio vía mailer del sistema en lugar de la notificación genérica.
     * Esto nos da control sobre el template y la URL del link.
     */
    public function sendPasswordResetNotification($token): void
    {
        $url = route('admin.password.reset', ['token' => $token, 'email' => $this->email]);

        Mail::to($this->email)->send(new PasswordResetMail($this, $url));
    }
}
