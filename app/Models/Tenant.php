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
        'default_currency',
        'supported_locales',
        'default_locale',
    ];

    protected function casts(): array
    {
        return [
            'settings'          => 'array',
            'enabled_modules'   => 'array',
            'supported_locales' => 'array',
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

    /**
     * Tipos de producto asignados al tenant. Multi-tipo soportado desde MVP.
     */
    public function productTypes(): BelongsToMany
    {
        return $this->belongsToMany(ProductType::class, 'tenant_product_types')
            ->withTimestamps();
    }

    /**
     * ¿El tenant tiene asignado el tipo identificado por slug?
     */
    public function hasProductType(string $slug): bool
    {
        return $this->productTypes()->where('slug', $slug)->exists();
    }

    /**
     * Tipos de lead asignados al tenant. MVP modelo B: la regla de negocio
     * permite UN solo tipo activo por tenant (validado en aplicación), pero
     * la pivot soporta N:N para migración futura al modelo A.
     */
    public function leadTypes(): BelongsToMany
    {
        return $this->belongsToMany(LeadType::class, 'tenant_lead_types')
            ->withTimestamps();
    }

    /**
     * Tipo de lead activo para este tenant (modelo B: 1 por tenant).
     * Devuelve null si el tenant no tiene tipo asignado todavía.
     */
    public function activeLeadType(): ?LeadType
    {
        return $this->leadTypes()->first();
    }

    /**
     * Tipos de cita asignados al tenant. Mismas reglas que leadTypes.
     */
    public function appointmentTypes(): BelongsToMany
    {
        return $this->belongsToMany(AppointmentType::class, 'tenant_appointment_types')
            ->withTimestamps();
    }

    /**
     * Tipo de cita activo para este tenant (modelo B: 1 por tenant).
     */
    public function activeAppointmentType(): ?AppointmentType
    {
        return $this->appointmentTypes()->first();
    }

    // ─── Locale helpers ───────────────────────────────────────────────────────

    /**
     * ¿El tenant soporta este locale? Si `supported_locales` es null (legacy
     * o backfill no corrido), asume sólo el primario.
     */
    public function supportsLocale(string $code): bool
    {
        $list = $this->supported_locales ?? [$this->default_locale ?? 'es'];

        return in_array($code, $list, true);
    }

    /**
     * Lista de locales soportados por el tenant. Garantiza que el
     * `default_locale` siempre está incluido (defensa contra config corrupta).
     *
     * @return array<int, string>
     */
    public function supportedLocalesList(): array
    {
        $primary = $this->default_locale ?: 'es';
        $list    = $this->supported_locales ?? [$primary];

        if (! in_array($primary, $list, true)) {
            $list[] = $primary;
        }

        return array_values($list);
    }

    /** ¿El tenant es bilingüe / multilingüe? Si sólo tiene 1 locale, mostrar UI legacy mono-idioma. */
    public function isMultilingual(): bool
    {
        return count($this->supportedLocalesList()) > 1;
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
