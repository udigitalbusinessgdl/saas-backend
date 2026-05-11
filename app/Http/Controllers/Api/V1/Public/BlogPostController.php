<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use Illuminate\Http\JsonResponse;

class BlogPostController extends Controller
{
    public function index(): JsonResponse
    {
        $posts = BlogPost::with(['translations', 'featuredMedia'])
            ->where('status', ContentStatus::Published)
            ->whereNull('deleted_at')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12);

        return response()->json([
            'data' => $posts->getCollection()->map(fn (BlogPost $p) => $this->formatPost($p, summary: true))->values()->all(),
            'meta' => [
                'current_page' => $posts->currentPage(),
                'last_page'    => $posts->lastPage(),
                'per_page'     => $posts->perPage(),
                'total'        => $posts->total(),
                'locale'       => app()->getLocale(),
            ],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $post = BlogPost::with(['translations', 'featuredMedia'])
            ->where('status', ContentStatus::Published)
            ->whereNull('deleted_at')
            ->where('slug', $slug)
            ->first();

        if (! $post) {
            return response()->json(['message' => 'Entrada no encontrada.'], 404);
        }

        return response()->json([
            'data' => $this->formatPost($post, summary: false),
            'meta' => ['locale' => app()->getLocale()],
        ]);
    }

    private function formatPost(BlogPost $post, bool $summary): array
    {
        $translation = $post->translation();

        $payload = [
            'id'             => $post->id,
            'slug'           => $post->slug,
            'title'          => $translation?->title,
            'subtitle'       => $translation?->subtitle,
            'published_at'   => $post->published_at?->toIso8601String(),
            'featured_image' => $post->featuredMedia ? [
                'url' => $post->featuredMedia->publicUrl(),
                'alt' => $post->featuredMedia->alt_text,
            ] : null,
        ];

        if (! $summary) {
            $payload['body']             = $translation?->body;
            $payload['meta_title']       = $translation?->meta_title;
            $payload['meta_description'] = $translation?->meta_description;
        }

        return $payload;
    }
}
