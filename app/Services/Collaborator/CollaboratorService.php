<?php

namespace App\Services\Collaborator;

use App\Enums\ContentStatus;
use App\Models\Collaborator;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Translation\TranslationUpserter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CollaboratorService
{
    private const TRANSLATABLE_FIELDS = ['bio'];

    public function store(array $data, ?User $user = null): Collaborator
    {
        return DB::transaction(function () use ($data, $user): Collaborator {
            $slug = $this->uniqueSlug($data['slug'] ?? Str::slug($data['full_name']));

            $collaborator = Collaborator::create([
                'slug'           => $slug,
                'full_name'      => $data['full_name'],
                'role_label'     => $data['role_label'],
                'photo_media_id' => $data['photo_media_id'] ?? null,
                'email'          => $data['email'] ?? null,
                'phone'          => $data['phone'] ?? null,
                'social'         => $this->cleanSocial($data['social'] ?? null),
                'status'         => ContentStatus::Draft,
                'sort_order'     => (int) ($data['sort_order'] ?? 0),
                'created_by'     => $user?->id,
                'updated_by'     => $user?->id,
            ]);

            TranslationUpserter::upsert(
                $collaborator,
                TranslationUpserter::fromRequest($data, 'translations', self::TRANSLATABLE_FIELDS),
                self::TRANSLATABLE_FIELDS,
            );

            return $collaborator->load('translations', 'esTranslation');
        });
    }

    public function update(Collaborator $collaborator, array $data, ?User $user = null): Collaborator
    {
        return DB::transaction(function () use ($collaborator, $data, $user): Collaborator {
            $slug = $data['slug'] ?? $collaborator->slug;
            if ($slug !== $collaborator->slug) {
                $slug = $this->uniqueSlug($slug, $collaborator->id);
            }

            $collaborator->update([
                'slug'           => $slug,
                'full_name'      => $data['full_name'],
                'role_label'     => $data['role_label'],
                'photo_media_id' => array_key_exists('photo_media_id', $data)
                    ? $data['photo_media_id']
                    : $collaborator->photo_media_id,
                'email'          => $data['email'] ?? null,
                'phone'          => $data['phone'] ?? null,
                'social'         => $this->cleanSocial($data['social'] ?? null),
                'sort_order'     => (int) ($data['sort_order'] ?? $collaborator->sort_order),
                'updated_by'     => $user?->id,
            ]);

            TranslationUpserter::upsert(
                $collaborator,
                TranslationUpserter::fromRequest($data, 'translations', self::TRANSLATABLE_FIELDS),
                self::TRANSLATABLE_FIELDS,
            );

            return $collaborator->fresh('translations', 'esTranslation');
        });
    }

    public function publish(Collaborator $collaborator, ?User $user = null): void
    {
        $before = $collaborator->only('status', 'published_at');
        $collaborator->update([
            'status'       => ContentStatus::Published,
            'published_at' => $collaborator->published_at ?? now(),
            'updated_by'   => $user?->id,
        ]);
        AuditService::log($collaborator, 'published', $user, $before, $collaborator->fresh()->only('status', 'published_at'));
    }

    public function archive(Collaborator $collaborator, ?User $user = null): void
    {
        $before = $collaborator->only('status');
        $collaborator->update(['status' => ContentStatus::Archived, 'updated_by' => $user?->id]);
        AuditService::log($collaborator, 'archived', $user, $before, ['status' => ContentStatus::Archived->value]);
    }

    public function delete(Collaborator $collaborator, ?User $user = null): void
    {
        AuditService::log($collaborator, 'deleted', $user, $collaborator->only('status', 'full_name'));
        $collaborator->update(['deleted_by' => $user?->id]);
        $collaborator->delete();
    }

    public function restore(Collaborator $collaborator, ?User $user = null): void
    {
        $collaborator->restore();
        $collaborator->update(['status' => ContentStatus::Draft, 'updated_by' => $user?->id]);
        AuditService::log($collaborator, 'restored', $user, [], ['status' => ContentStatus::Draft->value]);
    }

    /**
     * Acepta el array crudo del form y devuelve solo keys con valor real.
     * El campo `social` queda NULL si no hay URL alguna, en lugar de '{}'.
     */
    private function cleanSocial(?array $raw): ?array
    {
        if (! $raw) {
            return null;
        }

        $clean = collect($raw)
            ->map(fn ($v) => is_string($v) ? trim($v) : $v)
            ->filter(fn ($v) => filled($v))
            ->all();

        return $clean ?: null;
    }

    private function uniqueSlug(string $base, ?int $excludeId = null): string
    {
        $slug  = $base;
        $count = 1;

        while (
            Collaborator::withTrashed()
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
