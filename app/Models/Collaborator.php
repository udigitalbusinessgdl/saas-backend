<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Collaborator extends Model
{
    use BelongsToTenant, HasFactory, HasTranslations, SoftDeletes;

    protected $fillable = [
        'slug',
        'full_name',
        'role_label',
        'photo_media_id',
        'email',
        'phone',
        'social',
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
            'social'       => 'array',
            'sort_order'   => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function translations(): HasMany
    {
        return $this->hasMany(CollaboratorTranslation::class);
    }

    public function esTranslation(): HasOne
    {
        return $this->hasOne(CollaboratorTranslation::class)->where('lang_code', 'es');
    }

    public function photo(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'photo_media_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isDraft(): bool     { return $this->status === ContentStatus::Draft; }
    public function isPublished(): bool { return $this->status === ContentStatus::Published; }
    public function isArchived(): bool  { return $this->status === ContentStatus::Archived; }
}
