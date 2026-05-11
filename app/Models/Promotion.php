<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Promotion extends Model
{
    use BelongsToTenant, HasTranslations, SoftDeletes;

    protected $fillable = [
        'slug',
        'priority',
        'kind',
        'cta_url',
        'button_label',
        'start_at',
        'end_at',
        'media_id',
        'status',
        'published_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'status'       => ContentStatus::class,
            'priority'     => 'integer',
            'start_at'     => 'datetime',
            'end_at'       => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function translations(): HasMany
    {
        return $this->hasMany(PromotionTranslation::class);
    }

    public function esTranslation(): HasOne
    {
        return $this->hasOne(PromotionTranslation::class)
                    ->where('lang_code', 'es');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_id');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'promotion_products')
                    ->using(PromotionProduct::class)
                    ->withPivot('sort_order')
                    ->withTimestamps()
                    ->orderBy('promotion_products.sort_order');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function isDraft(): bool     { return $this->status === ContentStatus::Draft; }
    public function isPublished(): bool { return $this->status === ContentStatus::Published; }
    public function isArchived(): bool  { return $this->status === ContentStatus::Archived; }

    public function isActive(): bool
    {
        if (! $this->isPublished()) {
            return false;
        }

        $now = now();

        if ($this->start_at && $this->start_at->gt($now)) {
            return false;
        }

        if ($this->end_at && $this->end_at->lt($now)) {
            return false;
        }

        return true;
    }
}
