<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Tipo de producto. Global, gestionado por el super-admin.
 *
 * `attributes_schema` es un array JSON de definiciones — array de objetos
 * con keys: key, label, type, required, options (para select/multiselect),
 * help, group, default. Validación dinámica vive en
 * StoreProductRequest / UpdateProductRequest.
 *
 * Tipos soportados: string, text, number, boolean, date, select, multiselect.
 */
class ProductType extends Model
{
    use HasFactory, SoftDeletes;

    public const SUPPORTED_ATTRIBUTE_TYPES = [
        'string', 'text', 'number', 'boolean', 'date', 'select', 'multiselect',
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
        return $this->belongsToMany(Tenant::class, 'tenant_product_types')
            ->withTimestamps();
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    /**
     * Devuelve la definición de un atributo por key, o null si no existe.
     */
    public function attributeDefinition(string $key): ?array
    {
        foreach ($this->attributes_schema ?? [] as $def) {
            if (($def['key'] ?? null) === $key) {
                return $def;
            }
        }

        return null;
    }

    /**
     * Lista de keys de atributos requeridos según el schema.
     */
    public function requiredAttributeKeys(): array
    {
        return collect($this->attributes_schema ?? [])
            ->filter(fn ($def) => ! empty($def['required']))
            ->pluck('key')
            ->values()
            ->all();
    }
}
