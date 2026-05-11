<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Promotion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PromotionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $promotions = Promotion::with(['translations', 'media', 'products.translations'])
            ->where('status', ContentStatus::Published)
            ->where(fn ($q) => $q->whereNull('start_at')->orWhere('start_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('end_at')->orWhere('end_at', '>=', now()))
            ->orderByDesc('priority')
            ->orderByDesc('start_at')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'data' => $promotions->map(fn (Promotion $p) => $this->formatPromotion($p)),
            'meta' => ['locale' => app()->getLocale()],
        ]);
    }

    // ─── Private helpers ──────────────────────────────────────────────────────

    private function formatPromotion(Promotion $promotion): array
    {
        $t = $promotion->translation();

        return [
            'slug'         => $promotion->slug,
            'kind'         => $promotion->kind,
            'priority'     => $promotion->priority,
            'title'        => $t?->title,
            'subtitle'     => $t?->subtitle,
            'description'  => $t?->description,
            'button_label' => $promotion->button_label,
            'cta_url'      => $promotion->cta_url,
            'start_at'     => $promotion->start_at?->toIso8601String(),
            'end_at'       => $promotion->end_at?->toIso8601String(),
            'published_at' => $promotion->published_at?->toIso8601String(),
            'media'        => $promotion->media ? [
                'url'       => $promotion->media->publicUrl(),
                'alt_text'  => $promotion->media->alt_text,
                'mime_type' => $promotion->media->mime_type,
            ] : null,
            'products' => $promotion->products->map(fn ($product) => [
                'id'   => $product->id,
                'slug' => $product->slug,
                'name' => $product->translation()?->name,
            ])->values()->all(),
        ];
    }
}
