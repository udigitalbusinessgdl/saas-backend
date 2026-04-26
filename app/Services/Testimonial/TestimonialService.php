<?php

namespace App\Services\Testimonial;

use App\Enums\ContentStatus;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\DB;

class TestimonialService
{
    public function store(array $data, ?User $user = null): Testimonial
    {
        return DB::transaction(function () use ($data, $user): Testimonial {
            $testimonial = Testimonial::create([
                'customer_name'   => $data['customer_name'],
                'customer_title'  => $data['customer_title'] ?? null,
                'rating'          => (int) ($data['rating'] ?? 5),
                'avatar_media_id' => $data['avatar_media_id'] ?? null,
                'status'          => ContentStatus::Draft,
                'sort_order'      => (int) ($data['sort_order'] ?? 0),
                'created_by'      => $user?->id,
                'updated_by'      => $user?->id,
            ]);

            $testimonial->translations()->create([
                'lang_code' => 'es',
                'body'      => $data['body'],
            ]);

            return $testimonial->load('esTranslation');
        });
    }

    public function update(Testimonial $testimonial, array $data, ?User $user = null): Testimonial
    {
        return DB::transaction(function () use ($testimonial, $data, $user): Testimonial {
            $testimonial->update([
                'customer_name'   => $data['customer_name'],
                'customer_title'  => $data['customer_title'] ?? null,
                'rating'          => (int) ($data['rating'] ?? $testimonial->rating),
                'avatar_media_id' => array_key_exists('avatar_media_id', $data)
                    ? $data['avatar_media_id']
                    : $testimonial->avatar_media_id,
                'sort_order'      => (int) ($data['sort_order'] ?? $testimonial->sort_order),
                'updated_by'      => $user?->id,
            ]);

            $testimonial->translations()->updateOrCreate(
                ['lang_code' => 'es'],
                ['body' => $data['body']],
            );

            return $testimonial->fresh('esTranslation');
        });
    }

    public function publish(Testimonial $testimonial, ?User $user = null): void
    {
        $before = $testimonial->only('status', 'published_at');
        $testimonial->update([
            'status'       => ContentStatus::Published,
            'published_at' => $testimonial->published_at ?? now(),
            'updated_by'   => $user?->id,
        ]);
        AuditService::log($testimonial, 'published', $user, $before, $testimonial->fresh()->only('status', 'published_at'));
    }

    public function archive(Testimonial $testimonial, ?User $user = null): void
    {
        $before = $testimonial->only('status');
        $testimonial->update(['status' => ContentStatus::Archived, 'updated_by' => $user?->id]);
        AuditService::log($testimonial, 'archived', $user, $before, ['status' => ContentStatus::Archived->value]);
    }

    public function delete(Testimonial $testimonial, ?User $user = null): void
    {
        AuditService::log($testimonial, 'deleted', $user, $testimonial->only('status', 'customer_name'));
        $testimonial->update(['deleted_by' => $user?->id]);
        $testimonial->delete();
    }

    public function restore(Testimonial $testimonial, ?User $user = null): void
    {
        $testimonial->restore();
        $testimonial->update(['status' => ContentStatus::Draft, 'updated_by' => $user?->id]);
        AuditService::log($testimonial, 'restored', $user, [], ['status' => ContentStatus::Draft->value]);
    }
}
