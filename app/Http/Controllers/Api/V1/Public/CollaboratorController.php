<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Collaborator;
use Illuminate\Http\JsonResponse;

class CollaboratorController extends Controller
{
    public function index(): JsonResponse
    {
        $collaborators = Collaborator::with(['translations', 'photo'])
            ->where('status', ContentStatus::Published)
            ->whereNull('deleted_at')
            ->orderBy('sort_order')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'data' => $collaborators->map(fn (Collaborator $c) => $this->format($c))->values()->all(),
            'meta' => ['locale' => app()->getLocale()],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $collaborator = Collaborator::with(['translations', 'photo'])
            ->where('status', ContentStatus::Published)
            ->whereNull('deleted_at')
            ->where('slug', $slug)
            ->first();

        if (! $collaborator) {
            return response()->json(['message' => 'Colaborador no encontrado.'], 404);
        }

        return response()->json([
            'data' => $this->format($collaborator),
            'meta' => ['locale' => app()->getLocale()],
        ]);
    }

    private function format(Collaborator $c): array
    {
        return [
            'id'           => $c->id,
            'slug'         => $c->slug,
            'full_name'    => $c->full_name,
            'role_label'   => $c->role_label,
            'bio'          => $c->translation()?->bio,
            'photo'        => $c->photo ? [
                'url' => $c->photo->publicUrl(),
                'alt' => $c->photo->alt_text,
            ] : null,
            'email'        => $c->email,
            'phone'        => $c->phone,
            'social'       => $c->social ?? new \stdClass,
            'sort_order'   => $c->sort_order,
            'published_at' => $c->published_at?->toIso8601String(),
        ];
    }
}
