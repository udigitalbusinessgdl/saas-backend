<?php

namespace App\Services\Gallery;

use App\Enums\ContentStatus;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\MediaAsset;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Translation\TranslationUpserter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GalleryService
{
    private const TRANSLATABLE_FIELDS = ['name', 'description'];

    public function store(array $data, ?User $user = null): Gallery
    {
        return DB::transaction(function () use ($data, $user): Gallery {
            $primaryName = TranslationUpserter::primaryValue($data, 'name');
            $slug        = $this->uniqueSlug($data['slug'] ?? Str::slug($primaryName ?? ''));

            $gallery = Gallery::create([
                'slug'       => $slug,
                'status'     => ContentStatus::Draft,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'created_by' => $user?->id,
                'updated_by' => $user?->id,
            ]);

            TranslationUpserter::upsert(
                $gallery,
                TranslationUpserter::fromRequest($data, 'translations', self::TRANSLATABLE_FIELDS),
                self::TRANSLATABLE_FIELDS,
            );

            return $gallery->load('translations', 'esTranslation');
        });
    }

    public function update(Gallery $gallery, array $data, ?User $user = null): Gallery
    {
        return DB::transaction(function () use ($gallery, $data, $user): Gallery {
            $slug = $data['slug'] ?? $gallery->slug;
            if ($slug !== $gallery->slug) {
                $slug = $this->uniqueSlug($slug, $gallery->id);
            }

            $gallery->update([
                'slug'       => $slug,
                'sort_order' => (int) ($data['sort_order'] ?? $gallery->sort_order),
                'updated_by' => $user?->id,
            ]);

            TranslationUpserter::upsert(
                $gallery,
                TranslationUpserter::fromRequest($data, 'translations', self::TRANSLATABLE_FIELDS),
                self::TRANSLATABLE_FIELDS,
            );

            return $gallery->fresh('translations', 'esTranslation');
        });
    }

    public function publish(Gallery $gallery, ?User $user = null): void
    {
        $before = $gallery->only('status', 'published_at');
        $gallery->update([
            'status'       => ContentStatus::Published,
            'published_at' => $gallery->published_at ?? now(),
            'updated_by'   => $user?->id,
        ]);
        AuditService::log($gallery, 'published', $user, $before, $gallery->fresh()->only('status', 'published_at'));
    }

    public function archive(Gallery $gallery, ?User $user = null): void
    {
        $before = $gallery->only('status');
        $gallery->update(['status' => ContentStatus::Archived, 'updated_by' => $user?->id]);
        AuditService::log($gallery, 'archived', $user, $before, ['status' => ContentStatus::Archived->value]);
    }

    public function delete(Gallery $gallery, ?User $user = null): void
    {
        AuditService::log($gallery, 'deleted', $user, $gallery->only('status', 'slug'));
        $gallery->update(['deleted_by' => $user?->id]);
        $gallery->delete();
    }

    public function restore(Gallery $gallery, ?User $user = null): void
    {
        $gallery->restore();
        $gallery->update(['status' => ContentStatus::Draft, 'updated_by' => $user?->id]);
        AuditService::log($gallery, 'restored', $user, [], ['status' => ContentStatus::Draft->value]);
    }

    public function addItem(Gallery $gallery, MediaAsset $asset, ?string $caption = null, int $sortOrder = 0): GalleryItem
    {
        return GalleryItem::updateOrCreate(
            ['gallery_id' => $gallery->id, 'media_asset_id' => $asset->id],
            ['caption' => $caption, 'sort_order' => $sortOrder],
        );
    }

    public function removeItem(Gallery $gallery, int $itemId): void
    {
        GalleryItem::where('gallery_id', $gallery->id)
            ->where('id', $itemId)
            ->delete();
    }

    public function reorderItems(Gallery $gallery, array $orderedIds): void
    {
        foreach ($orderedIds as $position => $itemId) {
            GalleryItem::where('gallery_id', $gallery->id)
                ->where('id', $itemId)
                ->update(['sort_order' => $position]);
        }
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function uniqueSlug(string $base, ?int $excludeId = null): string
    {
        $slug  = $base;
        $count = 1;

        while (
            Gallery::withTrashed()
                ->where('slug', $slug)
                ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
                ->exists()
        ) {
            $slug = "{$base}-{$count}";
            $count++;
        }

        return $slug;
    }
}
