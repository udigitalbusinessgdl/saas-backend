<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class MediaAsset extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'disk',
        'path',
        'filename',
        'mime_type',
        'size',
        'alt_text',
        'uploaded_by',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function products(): MorphToMany
    {
        return $this->morphedByMany(Product::class, 'mediable')
                    ->withPivot('collection', 'sort_order')
                    ->withTimestamps();
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function publicUrl(): string
    {
        if ($this->disk === 'r2') {
            $baseUrl = rtrim((string) config('filesystems.disks.r2.url'), '/');
            $prefix = trim((string) config('filesystems.disks.r2.public_prefix', ''), '/');
            $path = ltrim($this->path, '/');

            if ($prefix !== '') {
                $path = $prefix.'/'.$path;
            }

            return $baseUrl.'/'.$path;
        }

        return Storage::disk($this->disk)->url($this->path);
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    public function humanSize(): string
    {
        $bytes = $this->size;

        if ($bytes < 1_024) {
            return $bytes.' B';
        }

        if ($bytes < 1_048_576) {
            return round($bytes / 1_024, 1).' KB';
        }

        return round($bytes / 1_048_576, 1).' MB';
    }

    /** Count active (non-deleted) usages across all mediables. */
    public function usageCount(): int
    {
        return \DB::table('mediables')
            ->where('media_asset_id', $this->id)
            ->count();
    }
}
