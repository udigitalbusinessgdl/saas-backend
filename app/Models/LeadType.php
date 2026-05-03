<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Tipo de lead. Global, gestionado por el super-admin. Espejo de ProductType.
 *
 * `attributes_schema` es un array JSON de definiciones — array de objetos
 * con keys: key, label, type, required, options (para select/multiselect),
 * help, group. Validación dinámica vive en StoreLeadRequest.
 *
 * A diferencia de ProductType, aquí `attributes_schema` puede estar vacío
 * `[]` — el tipo entonces solo define los campos comunes (lead-default).
 */
class LeadType extends Model
{
    use HasFactory, SoftDeletes;

    public const SUPPORTED_ATTRIBUTE_TYPES = [
        'string', 'text', 'number', 'boolean', 'date', 'select', 'multiselect',
    ];

    /**
     * Keys reservadas para campos comunes y el honeypot del endpoint público.
     * El super-admin NO puede definir un atributo del schema con ninguna de
     * estas keys: colisionarían con el contrato del POST /api/v1/leads.
     */
    public const RESERVED_ATTRIBUTE_KEYS = [
        'name', 'email', 'phone', 'message', 'product_slug',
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
        return $this->belongsToMany(Tenant::class, 'tenant_lead_types')
            ->withTimestamps();
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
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
