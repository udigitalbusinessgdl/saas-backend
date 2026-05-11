<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\ProductCategory;
use App\Support\Locale;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $primary = Locale::tenantDefault();

        // Contrato: solo retornar categorías publicadas con `name` no vacío en
        // el primario del tenant. Para el locale activo, el resolver hace
        // fallback al primario en formatCategory().
        $categories = ProductCategory::query()
            ->with('translations')
            ->where('status', ContentStatus::Published)
            ->whereNull('deleted_at')
            ->whereHas('translations', fn ($q) => $q
                ->where('lang_code', $primary)
                ->whereNotNull('name')
                ->where('name', '!=', ''))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => $categories->map(fn (ProductCategory $category) => $this->formatCategory($category))->values(),
            'meta' => ['locale' => app()->getLocale()],
        ]);
    }

    private function formatCategory(ProductCategory $category): array
    {
        $t = $category->translation();

        return [
            'id'          => $category->id,
            'slug'        => $category->slug,
            'name'        => $t?->name,
            'description' => $t?->description,
            'sort_order'  => $category->sort_order,
        ];
    }
}
