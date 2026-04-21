<?php

namespace App\Services\Product;

use App\Enums\ContentStatus;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategoryService
{
    public function store(array $data): ProductCategory
    {
        return DB::transaction(function () use ($data): ProductCategory {
            $slug = $this->uniqueSlug(
                $data['slug'] ?? Str::slug($data['name']),
            );

            $category = ProductCategory::create([
                'slug'       => $slug,
                'status'     => ContentStatus::Draft,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            $category->translations()->create([
                'lang_code'   => 'es',
                'name'        => $data['name'],
                'description' => $data['description'] ?? null,
            ]);

            return $category->load('esTranslation');
        });
    }

    public function update(ProductCategory $category, array $data): ProductCategory
    {
        return DB::transaction(function () use ($category, $data): ProductCategory {
            $slug = $data['slug'] ?? $category->slug;

            if ($slug !== $category->slug) {
                $slug = $this->uniqueSlug($slug, $category->id);
            }

            $category->update([
                'slug'       => $slug,
                'sort_order' => (int) ($data['sort_order'] ?? $category->sort_order),
            ]);

            $category->translations()->updateOrCreate(
                ['lang_code' => 'es'],
                ['name' => $data['name'], 'description' => $data['description'] ?? null],
            );

            return $category->fresh('esTranslation');
        });
    }

    public function publish(ProductCategory $category, ?User $user = null): void
    {
        $before = $category->only('status', 'published_at');
        $category->update([
            'status'       => ContentStatus::Published,
            'published_at' => $category->published_at ?? now(),
        ]);
        AuditService::log($category, 'published', $user, $before, $category->fresh()->only('status', 'published_at'));
    }

    public function archive(ProductCategory $category, ?User $user = null): void
    {
        $before = $category->only('status');
        $category->update(['status' => ContentStatus::Archived]);
        AuditService::log($category, 'archived', $user, $before, ['status' => ContentStatus::Archived->value]);
    }

    public function delete(ProductCategory $category, ?User $user = null): void
    {
        AuditService::log($category, 'deleted', $user, $category->only('status', 'slug'));
        $category->delete();
    }

    public function restore(ProductCategory $category, ?User $user = null): void
    {
        $category->restore();
        $category->update(['status' => ContentStatus::Draft]);
        AuditService::log($category, 'restored', $user, [], ['status' => ContentStatus::Draft->value]);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function uniqueSlug(string $base, ?int $excludeId = null): string
    {
        $slug  = $base;
        $count = 1;

        while (
            ProductCategory::withTrashed()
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
