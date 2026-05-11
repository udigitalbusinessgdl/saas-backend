<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasTranslations;
use Database\Factories\ProductCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductCategory extends Model
{
    /** @use HasFactory<ProductCategoryFactory> */
    use BelongsToTenant, HasFactory, HasTranslations, SoftDeletes;

    protected $fillable = [
        'slug',
        'status',
        'sort_order',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'status'       => ContentStatus::class,
            'published_at' => 'datetime',
            'sort_order'   => 'integer',
        ];
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function translations(): HasMany
    {
        return $this->hasMany(ProductCategoryTranslation::class);
    }

    public function esTranslation(): HasOne
    {
        return $this->hasOne(ProductCategoryTranslation::class)
                    ->where('lang_code', 'es');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function isDraft(): bool      { return $this->status === ContentStatus::Draft; }
    public function isPublished(): bool  { return $this->status === ContentStatus::Published; }
    public function isArchived(): bool   { return $this->status === ContentStatus::Archived; }
}
