<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\ProductCategory;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        // Contract guarantee: only return categories that have a Spanish translation.
        // Published categories without a name are not visible in the public API.
        $categories = ProductCategory::query()
            ->with('esTranslation')
            ->where('status', ContentStatus::Published)
            ->whereNull('deleted_at')
            ->whereHas('esTranslation', fn ($q) => $q->whereNotNull('name')->where('name', '!=', ''))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => $categories->map(fn (ProductCategory $category) => [
                'id'          => $category->id,
                'slug'        => $category->slug,
                'name'        => $category->esTranslation?->name,
                'description' => $category->esTranslation?->description,
                'sort_order'  => $category->sort_order,
            ])->values(),
        ]);
    }
}
