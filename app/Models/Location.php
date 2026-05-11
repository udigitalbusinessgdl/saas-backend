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

class Location extends Model
{
    use BelongsToTenant, HasFactory, HasTranslations, SoftDeletes;

    protected $fillable = [
        'slug',
        'address',
        'city',
        'state',
        'country_code',
        'lat',
        'lng',
        'maps_url',
        'whatsapp_url',
        'phone',
        'email',
        'phones',
        'is_primary',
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
            'lat'          => 'decimal:6',
            'lng'          => 'decimal:6',
            'is_primary'   => 'boolean',
            'phones'       => 'array',
            'sort_order'   => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function translations(): HasMany
    {
        return $this->hasMany(LocationTranslation::class);
    }

    public function esTranslation(): HasOne
    {
        return $this->hasOne(LocationTranslation::class)
            ->where('lang_code', 'es');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isDraft(): bool
    {
        return $this->status === ContentStatus::Draft;
    }

    public function isPublished(): bool
    {
        return $this->status === ContentStatus::Published;
    }

    public function isArchived(): bool
    {
        return $this->status === ContentStatus::Archived;
    }
}
