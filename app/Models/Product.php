<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasTranslations;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use BelongsToTenant, HasFactory, HasTranslations, SoftDeletes;

    protected $fillable = [
        'product_category_id',
        'product_type_id',
        'slug',
        'sku',
        'price',
        'status',
        'sort_order',
        'published_at',
        'image_path',
        'attributes',
    ];

    protected function casts(): array
    {
        return [
            'status'       => ContentStatus::class,
            'published_at' => 'datetime',
            'price'        => 'decimal:2',
            'sort_order'   => 'integer',
            'attributes'   => 'array',
        ];
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function productType(): BelongsTo
    {
        return $this->belongsTo(ProductType::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ProductTranslation::class);
    }

    public function esTranslation(): HasOne
    {
        return $this->hasOne(ProductTranslation::class)
                    ->where('lang_code', 'es');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function prices(): HasMany
    {
        return $this->hasMany(ProductPrice::class);
    }

    /**
     * Precio actualmente vigente (is_current = true, el más reciente si hubiera duplicados).
     */
    public function currentPrice(): HasOne
    {
        return $this->hasOne(ProductPrice::class)
                    ->where('is_current', true)
                    ->latestOfMany();
    }

    public function media(): MorphToMany
    {
        return $this->morphToMany(MediaAsset::class, 'mediable')
                    ->withPivot('collection', 'sort_order')
                    ->withTimestamps()
                    ->orderBy('mediables.sort_order');
    }

    /** Imágenes de galería del producto, ordenadas por sort_order ASC, id ASC. */
    public function galleryImages(): MorphToMany
    {
        return $this->morphToMany(MediaAsset::class, 'mediable')
                    ->withPivot('collection', 'sort_order')
                    ->withTimestamps()
                    ->where('mediables.collection', 'gallery')
                    ->orderBy('mediables.sort_order')
                    ->orderBy('media_assets.id');
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function isDraft(): bool      { return $this->status === ContentStatus::Draft; }
    public function isPublished(): bool  { return $this->status === ContentStatus::Published; }
    public function isArchived(): bool   { return $this->status === ContentStatus::Archived; }

    /**
     * Lee un atributo del JSON `attributes` (los específicos del tipo).
     *
     * Se llama `attr` y NO `attribute` para evitar colisión con la propiedad
     * interna `Model::$attributes` (el bag de columnas) y con el contrato
     * de accessors `getXAttribute`. Ejemplos:
     *   $product->attr('ingredients')
     *   $product->attr('servings', 0)
     */
    public function attr(string $key, mixed $default = null): mixed
    {
        $bag = $this->getAttribute('attributes') ?? [];

        return $bag[$key] ?? $default;
    }
}
