<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Tipo de cita. Global, gestionado por el super-admin. Espejo de LeadType.
 * Ver docblock de LeadType para detalles del shape de attributes_schema.
 */
class AppointmentType extends Model
{
    use HasFactory, SoftDeletes;

    public const SUPPORTED_ATTRIBUTE_TYPES = [
        'string', 'text', 'number', 'boolean', 'date', 'select', 'multiselect',
    ];

    /**
     * Keys reservadas para campos comunes y el honeypot del endpoint público
     * de citas.
     */
    public const RESERVED_ATTRIBUTE_KEYS = [
        'name', 'email', 'phone', 'topic', 'requested_at',
        'attributes', 'website',
    ];

    protected $fillable = [
        'slug',
        'label',
        'singular_label',
        'plural_label',
        'description',
        'attributes_schema',
    ];

    protected function casts(): array
    {
        return [
            'attributes_schema' => 'array',
        ];
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'tenant_appointment_types')
            ->withTimestamps();
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function attributeDefinition(string $key): ?array
    {
        foreach ($this->attributes_schema ?? [] as $def) {
            if (($def['key'] ?? null) === $key) {
                return $def;
            }
        }

        return null;
    }

    public function requiredAttributeKeys(): array
    {
        return collect($this->attributes_schema ?? [])
            ->filter(fn ($def) => ! empty($def['required']))
            ->pluck('key')
            ->values()
            ->all();
    }
}
