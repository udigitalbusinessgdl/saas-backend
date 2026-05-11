<?php

namespace App\Services\Product;

use App\Enums\ContentStatus;
use App\Models\Product;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Media\MediaService;
use App\Services\Pricing\PricingService;
use App\Services\Translation\TranslationUpserter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductService
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly MediaService $media,
    ) {}

    /**
     * @param  array<int, UploadedFile>  $mediaFiles
     */
    public function store(array $data, User $user, array $mediaFiles = []): Product
    {
        return DB::transaction(function () use ($data, $user, $mediaFiles): Product {
            $primaryName = TranslationUpserter::primaryValue($data, 'name');

            $slug = $this->uniqueSlug(
                $data['slug'] ?? Str::slug($primaryName ?? ''),
            );

            $product = Product::create([
                'product_category_id' => $data['product_category_id'] ?? null,
                'product_type_id'     => $data['product_type_id'] ?? null,
                'slug'                => $slug,
                'sku'                 => $data['sku'] ?? null,
                // price no se escribe directamente; pasa por PricingService
                'status'              => ContentStatus::Draft,
                'sort_order'          => (int) ($data['sort_order'] ?? 0),
                'image_path'          => $data['image_path'] ?? null,
                'attributes'          => $data['attributes'] ?? null,
            ]);

            TranslationUpserter::upsert(
                $product,
                TranslationUpserter::fromRequest($data, 'translations', ['name', 'description']),
                ['name', 'description'],
            );

            // Si se proporcionó un precio inicial, registrarlo en el historial.
            if (isset($data['price']) && $data['price'] !== null && (float) $data['price'] > 0) {
                $this->pricing->setCurrent($product, [
                    'price_amount'  => $data['price'],
                    'currency_code' => $data['currency_code'] ?? config('currencies.default', 'MXN'),
                    'created_by'    => $data['created_by'] ?? null,
                ]);
            }

            $firstUploadedPath = null;

            foreach ($mediaFiles as $index => $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }

                $asset = $this->media->upload($file, $user);
                $this->media->attach($asset, $product, 'gallery', (int) $index);

                if ($firstUploadedPath === null) {
                    $firstUploadedPath = $asset->path;
                }
            }

            if ($firstUploadedPath !== null && empty($product->image_path)) {
                $product->update(['image_path' => $firstUploadedPath]);
            }

            return $product->load('translations', 'esTranslation', 'category');
        });
    }

    public function update(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data): Product {
            $slug = $data['slug'] ?? $product->slug;

            if ($slug !== $product->slug) {
                $slug = $this->uniqueSlug($slug, $product->id);
            }

            $product->update([
                'product_category_id' => $data['product_category_id'] ?? $product->product_category_id,
                // product_type_id NO se actualiza desde update — el tipo es
                // fijo post-creación. Si se quiere cambiar, hay que crear un
                // nuevo producto. Decisión registrada en docs/mvp1/0014-product-types.md.
                'slug'                => $slug,
                'sku'                 => $data['sku'] ?? $product->sku,
                // price no se escribe directamente; cambios de precio usan la pestaña Precios
                'sort_order'          => (int) ($data['sort_order'] ?? $product->sort_order),
                'image_path'          => $data['image_path'] ?? $product->image_path,
                'attributes'          => array_key_exists('attributes', $data) ? $data['attributes'] : $product->attributes,
            ]);

            TranslationUpserter::upsert(
                $product,
                TranslationUpserter::fromRequest($data, 'translations', ['name', 'description']),
                ['name', 'description'],
            );

            return $product->fresh('translations', 'esTranslation', 'category');
        });
    }


    public function publish(Product $product, ?User $user = null): void
    {
        $before = $product->only('status', 'published_at');
        $product->update([
            'status'       => ContentStatus::Published,
            'published_at' => $product->published_at ?? now(),
        ]);
        AuditService::log($product, 'published', $user, $before, $product->fresh()->only('status', 'published_at'));
    }

    public function archive(Product $product, ?User $user = null): void
    {
        $before = $product->only('status');
        $product->update(['status' => ContentStatus::Archived]);
        AuditService::log($product, 'archived', $user, $before, ['status' => ContentStatus::Archived->value]);
    }

    public function delete(Product $product, ?User $user = null): void
    {
        AuditService::log($product, 'deleted', $user, $product->only('status', 'slug'));
        $product->delete();
    }

    public function restore(Product $product, ?User $user = null): void
    {
        $product->restore();
        $product->update(['status' => ContentStatus::Draft]);
        AuditService::log($product, 'restored', $user, [], ['status' => ContentStatus::Draft->value]);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function uniqueSlug(string $base, ?int $excludeId = null): string
    {
        $slug  = $base;
        $count = 1;

        while (
            Product::withTrashed()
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
