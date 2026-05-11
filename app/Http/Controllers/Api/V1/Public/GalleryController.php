<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Models\GalleryItem;
use Illuminate\Http\JsonResponse;

class GalleryController extends Controller
{
    public function index(): JsonResponse
    {
        $galleries = Gallery::with(['translations', 'items.media'])
            ->where('status', ContentStatus::Published)
            ->whereNull('deleted_at')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => $galleries->map(fn (Gallery $g) => $this->formatGallery($g)),
            'meta' => ['locale' => app()->getLocale()],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $gallery = Gallery::with(['translations', 'items.media'])
            ->where('status', ContentStatus::Published)
            ->whereNull('deleted_at')
            ->where('slug', $slug)
            ->first();

        if (! $gallery) {
            return response()->json(['message' => 'Galería no encontrada.'], 404);
        }

        return response()->json([
            'data' => $this->formatGallery($gallery),
            'meta' => ['locale' => app()->getLocale()],
        ]);
    }

    // ─── Private helpers ──────────────────────────────────────────────────────

    private function formatGallery(Gallery $gallery): array
    {
        $t = $gallery->translation();

        return [
            'id'          => $gallery->id,
            'slug'        => $gallery->slug,
            'name'        => $t?->name,
            'description' => $t?->description,
            'sort_order'  => $gallery->sort_order,
            'published_at'=> $gallery->published_at?->toIso8601String(),
            'items'       => $gallery->items->map(fn (GalleryItem $item) => $this->formatItem($item))->values()->all(),
        ];
    }

    private function formatItem(GalleryItem $item): array
    {
        $asset = $item->media;

        return [
            'id'         => $item->id,
            'full_url'   => $asset?->publicUrl(),
            'thumb_url'  => null,   // reserved for future CDN thumbnail support
            'alt'        => $asset?->alt_text,
            'caption'    => $item->caption,
            'sort_order' => $item->sort_order,
            'mime_type'  => $asset?->mime_type,
        ];
    }
}
