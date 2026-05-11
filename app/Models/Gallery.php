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

class Gallery extends Model
{
    use BelongsToTenant, HasTranslations, SoftDeletes;

    protected $fillable = [
        'slug',
        'status',
        'sort_order',
        'published_at',
        'created_by',
        'updated_by',
        'deleted_by',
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
        return $this->hasMany(GalleryTranslation::class);
    }

    public function esTranslation(): HasOne
    {
        return $this->hasOne(GalleryTranslation::class)->where('lang_code', 'es');
    }

    public function items(): HasMany
    {
        return $this->hasMany(GalleryItem::class)->orderBy('sort_order')->orderBy('id');
    }

    /** All MediaAssets linked to this gallery via gallery_items. */
    public function media(): BelongsToMany
    {
        return $this->belongsToMany(MediaAsset::class, 'gallery_items')
                    ->withPivot('sort_order', 'caption')
                    ->withTimestamps()
                    ->orderBy('gallery_items.sort_order')
                    ->orderBy('media_assets.id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function isDraft(): bool     { return $this->status === ContentStatus::Draft; }
    public function isPublished(): bool { return $this->status === ContentStatus::Published; }
    public function isArchived(): bool  { return $this->status === ContentStatus::Archived; }
}
