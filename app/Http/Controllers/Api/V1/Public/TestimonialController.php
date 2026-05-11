<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use Illuminate\Http\JsonResponse;

class TestimonialController extends Controller
{
    public function index(): JsonResponse
    {
        $testimonials = Testimonial::with(['translations', 'avatar'])
            ->where('status', ContentStatus::Published)
            ->whereNull('deleted_at')
            ->orderBy('sort_order')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'data' => $testimonials->map(fn (Testimonial $t) => [
                'id'             => $t->id,
                'customer_name'  => $t->customer_name,
                'customer_title' => $t->customer_title,
                'rating'         => $t->rating,
                'body'           => $t->translation()?->body,
                'avatar'         => $t->avatar ? [
                    'url' => $t->avatar->publicUrl(),
                    'alt' => $t->avatar->alt_text,
                ] : null,
                'sort_order'     => $t->sort_order,
                'published_at'   => $t->published_at?->toIso8601String(),
            ])->values()->all(),
            'meta' => ['locale' => app()->getLocale()],
        ]);
    }
}
