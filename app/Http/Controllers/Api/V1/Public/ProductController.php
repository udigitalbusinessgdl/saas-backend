<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\MediaAsset;
use App\Models\Product;
use App\Models\ProductTranslation;
use App\Support\Locale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $primary = Locale::tenantDefault();

        // Contrato: solo retornar productos publicados que tengan traducción
        // al primario del tenant con `name` no vacío. Para el locale activo,
        // el resolver del Resource hará fallback al primario si no existe la
        // traducción en el idioma pedido.
        $products = Product::with(['translations', 'currentPrice', 'category.translations', 'galleryImages', 'productType'])
            ->where('status', ContentStatus::Published)
            ->whereHas('translations', fn ($q) => $q
                ->where('lang_code', $primary)
                ->whereNotNull('name')
                ->where('name', '!=', ''))
            ->when($request->category, fn ($q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(15);

        $data = $products->map(fn (Product $p) => $this->formatProduct($p));

        return response()->json([
            'data'   => $data,
            'meta'   => [
                'total'     => $products->total(),
                'page'      => $products->currentPage(),
                'per_page'  => $products->perPage(),
                'last_page' => $products->lastPage(),
                'locale'    => app()->getLocale(),
            ],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $primary = Locale::tenantDefault();

        $product = Product::with(['translations', 'currentPrice', 'category.translations', 'galleryImages', 'productType'])
            ->where('status', ContentStatus::Published)
            ->whereHas('translations', fn ($q) => $q
                ->where('lang_code', $primary)
                ->whereNotNull('name')
                ->where('name', '!=', ''))
            ->where('slug', $slug)
            ->first();

        if (! $product) {
            return response()->json(['message' => 'Producto no encontrado.'], 404);
        }

        return response()->json([
            'data' => $this->formatProduct($product),
            'meta' => ['locale' => app()->getLocale()],
        ]);
    }

    // ─── Private helpers ──────────────────────────────────────────────────────

    private function formatProduct(Product $product): array
    {
        $cp = $product->currentPrice;

        /** @var ProductTranslation|null $t */
        $t = $product->translation();          // resolved with fallback

        // Imágenes desde la relación galleryImages (eager-loaded)
        $images = $product->galleryImages->map(fn (MediaAsset $asset, int $idx) => [
            'url'         => $asset->publicUrl(),
            'alt'         => $asset->alt_text,
            'sort_order'  => $asset->pivot->sort_order,
            'is_featured' => $idx === 0,
        ])->values()->all();

        $featuredImage = ! empty($images) ? [
            'url' => $images[0]['url'],
            'alt' => $images[0]['alt'],
        ] : ($product->image_path ? [
            'url' => $product->image_path,
            'alt' => $t?->name,
        ] : null);

        $catT = $product->category?->translation();

        return [
            'id'             => $product->id,
            'slug'           => $product->slug,
            'sku'            => $product->sku,
            'name'           => $t?->name,
            'description'    => $t?->description,
            'image_path'     => $product->image_path,
            'featured_image' => $featuredImage,
            'images'         => $images,
            'category'       => $product->category ? [
                'id'   => $product->category->id,
                'slug' => $product->category->slug,
                'name' => $catT?->name,
            ] : null,
            'type' => $product->productType ? [
                'slug'  => $product->productType->slug,
                'label' => $product->productType->label,
            ] : null,
            // Atributos específicos del tipo. El frontend los interpreta
            // según el contexto del tenant. Estructura: { key => value }.
            'attributes' => $product->attributes ?? new \stdClass(),
            'price' => $cp ? [
                'amount'        => (float) $cp->price_amount,
                'currency_code' => $cp->currency_code,
                'formatted'     => $cp->formattedAmount(),
            ] : null,
            'published_at' => $product->published_at?->toIso8601String(),
        ];
    }
}
