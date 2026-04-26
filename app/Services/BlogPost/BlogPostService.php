<?php

namespace App\Services\BlogPost;

use App\Enums\ContentStatus;
use App\Models\BlogPost;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BlogPostService
{
    public function store(array $data, ?User $user = null): BlogPost
    {
        return DB::transaction(function () use ($data, $user): BlogPost {
            $slug = $this->uniqueSlug($data['slug'] ?? Str::slug($data['title']));

            $post = BlogPost::create([
                'slug'              => $slug,
                'status'            => ContentStatus::Draft,
                'author_id'         => $data['author_id'] ?? $user?->id,
                'featured_media_id' => $data['featured_media_id'] ?? null,
                'created_by'        => $user?->id,
                'updated_by'        => $user?->id,
            ]);

            $post->translations()->create([
                'lang_code'        => 'es',
                'title'            => $data['title'],
                'subtitle'         => $data['subtitle'] ?? null,
                'body'             => $data['body'] ?? null,
                'meta_title'       => $data['meta_title'] ?? null,
                'meta_description' => $data['meta_description'] ?? null,
            ]);

            return $post->load('esTranslation');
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

            $post->translations()->updateOrCreate(
                ['lang_code' => 'es'],
                [
                    'title'            => $data['title'],
                    'subtitle'         => $data['subtitle'] ?? null,
                    'body'             => $data['body'] ?? null,
                    'meta_title'       => $data['meta_title'] ?? null,
                    'meta_description' => $data['meta_description'] ?? null,
                ],
            );

            return $post->fresh('esTranslation');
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
