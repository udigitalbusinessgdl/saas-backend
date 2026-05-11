<?php

namespace App\Services\BlogPost;

use App\Enums\ContentStatus;
use App\Models\BlogPost;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Translation\TranslationUpserter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BlogPostService
{
    private const TRANSLATABLE_FIELDS = ['title', 'subtitle', 'body', 'meta_title', 'meta_description'];

    public function store(array $data, ?User $user = null): BlogPost
    {
        return DB::transaction(function () use ($data, $user): BlogPost {
            $primaryTitle = TranslationUpserter::primaryValue($data, 'title');
            $slug         = $this->uniqueSlug($data['slug'] ?? Str::slug($primaryTitle ?? ''));

            $post = BlogPost::create([
                'slug'              => $slug,
                'status'            => ContentStatus::Draft,
                'author_id'         => $data['author_id'] ?? $user?->id,
                'featured_media_id' => $data['featured_media_id'] ?? null,
                'created_by'        => $user?->id,
                'updated_by'        => $user?->id,
            ]);

            TranslationUpserter::upsert(
                $post,
                TranslationUpserter::fromRequest($data, 'translations', self::TRANSLATABLE_FIELDS),
                self::TRANSLATABLE_FIELDS,
            );

            return $post->load('translations', 'esTranslation');
        });
    }

    public function update(BlogPost $post, array $data, ?User $user = null): BlogPost
    {
        return DB::transaction(function () use ($post, $data, $user): BlogPost {
            $slug = $data['slug'] ?? $post->slug;
            if ($slug !== $post->slug) {
                $slug = $this->uniqueSlug($slug, $post->id);
            }

            $post->update([
                'slug'              => $slug,
                'author_id'         => $data['author_id'] ?? $post->author_id,
                'featured_media_id' => array_key_exists('featured_media_id', $data)
                    ? $data['featured_media_id']
                    : $post->featured_media_id,
                'updated_by'        => $user?->id,
            ]);

            TranslationUpserter::upsert(
                $post,
                TranslationUpserter::fromRequest($data, 'translations', self::TRANSLATABLE_FIELDS),
                self::TRANSLATABLE_FIELDS,
            );

            return $post->fresh('translations', 'esTranslation');
        });
    }

    public function publish(BlogPost $post, ?User $user = null): void
    {
        $before = $post->only('status', 'published_at');
        $post->update([
            'status'       => ContentStatus::Published,
            'published_at' => $post->published_at ?? now(),
            'updated_by'   => $user?->id,
        ]);
        AuditService::log($post, 'published', $user, $before, $post->fresh()->only('status', 'published_at'));
    }

    public function archive(BlogPost $post, ?User $user = null): void
    {
        $before = $post->only('status');
        $post->update(['status' => ContentStatus::Archived, 'updated_by' => $user?->id]);
        AuditService::log($post, 'archived', $user, $before, ['status' => ContentStatus::Archived->value]);
    }

    public function delete(BlogPost $post, ?User $user = null): void
    {
        AuditService::log($post, 'deleted', $user, $post->only('status', 'slug'));
        $post->update(['deleted_by' => $user?->id]);
        $post->delete();
    }

    public function restore(BlogPost $post, ?User $user = null): void
    {
        $post->restore();
        $post->update(['status' => ContentStatus::Draft, 'updated_by' => $user?->id]);
        AuditService::log($post, 'restored', $user, [], ['status' => ContentStatus::Draft->value]);
    }

    private function uniqueSlug(string $base, ?int $excludeId = null): string
    {
        $slug  = $base;
        $count = 1;

        while (
            BlogPost::withTrashed()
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
