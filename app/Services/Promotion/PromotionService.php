<?php

namespace App\Services\Promotion;

use App\Enums\ContentStatus;
use App\Models\Promotion;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Translation\TranslationUpserter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PromotionService
{
    private const TRANSLATABLE_FIELDS = ['title', 'subtitle', 'description'];

    public function store(array $data, User $user): Promotion
    {
        return DB::transaction(function () use ($data, $user): Promotion {
            $primaryTitle = TranslationUpserter::primaryValue($data, 'title');
            $slug         = $this->uniqueSlug($data['slug'] ?? Str::slug($primaryTitle ?? ''));

            $promotion = Promotion::create([
                'slug'         => $slug,
                'priority'     => (int) ($data['priority'] ?? 0),
                'kind'         => $data['kind'] ?? null,
                'cta_url'      => $data['cta_url'] ?? null,
                'button_label' => $data['button_label'] ?? null,
                'start_at'     => $data['start_at'] ?? null,
                'end_at'       => $data['end_at'] ?? null,
                'media_id'     => $data['media_id'] ?? null,
                'status'       => ContentStatus::Draft,
                'created_by'   => $user->id,
                'updated_by'   => $user->id,
            ]);

            TranslationUpserter::upsert(
                $promotion,
                TranslationUpserter::fromRequest($data, 'translations', self::TRANSLATABLE_FIELDS),
                self::TRANSLATABLE_FIELDS,
            );

            $this->syncProducts($promotion, $data['product_ids'] ?? []);

            AuditService::log($promotion, 'created', $user);

            return $promotion->load('translations', 'esTranslation', 'media', 'products');
        });
    }

    public function update(Promotion $promotion, array $data, User $user): Promotion
    {
        return DB::transaction(function () use ($promotion, $data, $user): Promotion {
            $slug = $data['slug'] ?? $promotion->slug;

            if ($slug !== $promotion->slug) {
                $slug = $this->uniqueSlug($slug, $promotion->id);
            }

            $promotion->update([
                'slug'         => $slug,
                'priority'     => (int) ($data['priority'] ?? $promotion->priority),
                'kind'         => $data['kind'] ?? $promotion->kind,
                'cta_url'      => $data['cta_url'] ?? $promotion->cta_url,
                'button_label' => $data['button_label'] ?? $promotion->button_label,
                'start_at'     => $data['start_at'] ?? $promotion->start_at,
                'end_at'       => $data['end_at'] ?? $promotion->end_at,
                'media_id'     => array_key_exists('media_id', $data)
                    ? $data['media_id']
                    : $promotion->media_id,
                'updated_by'   => $user->id,
            ]);

            TranslationUpserter::upsert(
                $promotion,
                TranslationUpserter::fromRequest($data, 'translations', self::TRANSLATABLE_FIELDS),
                self::TRANSLATABLE_FIELDS,
            );

            if (array_key_exists('product_ids', $data)) {
                $this->syncProducts($promotion, $data['product_ids'] ?? []);
            }

            AuditService::log($promotion, 'updated', $user);

            return $promotion->fresh('translations', 'esTranslation', 'media', 'products');
        });
    }

    public function publish(Promotion $promotion, User $user): void
    {
        $promotion->update([
            'status'       => ContentStatus::Published,
            'published_at' => $promotion->published_at ?? now(),
            'updated_by'   => $user->id,
        ]);

        AuditService::log($promotion, 'published', $user);
    }

    public function archive(Promotion $promotion, User $user): void
    {
        $promotion->update([
            'status'     => ContentStatus::Archived,
            'updated_by' => $user->id,
        ]);

        AuditService::log($promotion, 'archived', $user);
    }

    public function delete(Promotion $promotion, User $user): void
    {
        AuditService::log($promotion, 'deleted', $user);

        $promotion->delete();
    }

    public function restore(Promotion $promotion, User $user): void
    {
        $promotion->restore();
        $promotion->update([
            'status'     => ContentStatus::Draft,
            'updated_by' => $user->id,
        ]);

        AuditService::log($promotion, 'restored', $user);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function syncProducts(Promotion $promotion, array $productIds): void
    {
        $sync = collect($productIds)
            ->values()
            ->mapWithKeys(fn ($id, $i) => [(int) $id => ['sort_order' => $i]])
            ->all();

        $promotion->products()->sync($sync);
    }

    private function uniqueSlug(string $base, ?int $excludeId = null): string
    {
        $slug  = $base;
        $count = 1;

        while (
            Promotion::withTrashed()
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
