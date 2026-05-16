<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class MediaAsset extends Model
{
    use BelongsToTenant, HasFactory, SoftDeletes;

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
        // disk='external': la imagen vive en un CDN/sitio de terceros y `path`
        // es ya una URL absoluta. Útil para referenciar fotos del sitio anterior
        // del cliente sin duplicar binarios. No se mezcla con uploads del tenant.
        if ($this->disk === 'external' && (str_starts_with($this->path, 'http://') || str_starts_with($this->path, 'https://'))) {
            return $this->path;
        }

        // r2_root: uploads multi-tenant nuevos (path absoluto al bucket,
        // ej. `tenants/{slug}/media/...`). R2_URL ya apunta al raíz del
        // bucket público, así que no se antepone prefijo.
        if ($this->disk === 'r2_root') {
            $baseUrl = rtrim((string) config('filesystems.disks.r2_root.url'), '/');

            return $baseUrl.'/'.ltrim($this->path, '/');
        }

        // r2: assets legacy del primer tenant (Pastelería América), guardados
        // bajo el prefijo R2_ROOT (ej. `clients/pasteleria-america/`). Se
        // mantiene este camino para no romper URLs ya emitidas; los uploads
        // nuevos van por `r2_root`.
        if ($this->disk === 'r2') {
            $baseUrl = rtrim((string) config('filesystems.disks.r2.url'), '/');
            $publicPrefix = trim((string) config('filesystems.disks.r2.public_prefix', ''), '/');
            $root = trim((string) config('filesystems.disks.r2.root', ''), '/');
            $path = ltrim($this->path, '/');

            // Prefijo del URL público:
            //   1. R2_PUBLIC_PREFIX (override explícito, ej. CDN con path distinto al bucket)
            //   2. R2_ROOT (lo que Flysystem antepuso al guardar el archivo)
            //
            // Sin esta caída, el bug clásico: archivo guardado en
            // pub-X.r2.dev/clients/foo/media/img.jpg pero URL apuntaba a
            // pub-X.r2.dev/media/img.jpg → 404.
            $prefix = $publicPrefix !== '' ? $publicPrefix : $root;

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
