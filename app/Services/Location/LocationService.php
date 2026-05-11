<?php

namespace App\Services\Location;

use App\Enums\ContentStatus;
use App\Models\Location;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Translation\TranslationUpserter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LocationService
{
    private const TRANSLATABLE_FIELDS = ['name', 'description', 'hours_text'];

    public function store(array $data, User $user): Location
    {
        return DB::transaction(function () use ($data, $user): Location {
            $primaryName = TranslationUpserter::primaryValue($data, 'name');
            $slug        = $this->uniqueSlug($data['slug'] ?? Str::slug($primaryName ?? ''));

            $location = Location::create([
                'slug'         => $slug,
                'address'      => $data['address'],
                'city'         => $data['city'] ?? '',
                'state'        => $data['state'] ?? '',
                'country_code' => $data['country_code'] ?? 'MX',
                'lat'          => $data['lat'] ?? null,
                'lng'          => $data['lng'] ?? null,
                'maps_url'     => $data['maps_url'] ?? null,
                'whatsapp_url' => $data['whatsapp_url'] ?? null,
                'phone'        => $data['phone'] ?? null,
                'email'        => $data['email'] ?? null,
                'phones'       => $data['phones'] ?? null,
                'is_primary'   => (bool) ($data['is_primary'] ?? false),
                'status'       => ContentStatus::Draft,
                'sort_order'   => (int) ($data['sort_order'] ?? 0),
                'created_by'   => $user->id,
                'updated_by'   => $user->id,
            ]);

            TranslationUpserter::upsert(
                $location,
                TranslationUpserter::fromRequest($data, 'translations', self::TRANSLATABLE_FIELDS),
                self::TRANSLATABLE_FIELDS,
            );

            AuditService::log($location, 'created', $user);

            return $location->load('translations', 'esTranslation');
        });
    }

    public function update(Location $location, array $data, User $user): Location
    {
        return DB::transaction(function () use ($location, $data, $user): Location {
            $slug = $data['slug'] ?? $location->slug;

            if ($slug !== $location->slug) {
                $slug = $this->uniqueSlug($slug, $location->id);
            }

            $location->update([
                'slug'         => $slug,
                'address'      => $data['address'],
                'city'         => $data['city'] ?? '',
                'state'        => $data['state'] ?? '',
                'country_code' => $data['country_code'] ?? 'MX',
                'lat'          => $data['lat'] ?? null,
                'lng'          => $data['lng'] ?? null,
                'maps_url'     => $data['maps_url'] ?? null,
                'whatsapp_url' => $data['whatsapp_url'] ?? null,
                'phone'        => $data['phone'] ?? null,
                'email'        => $data['email'] ?? null,
                'phones'       => $data['phones'] ?? null,
                'is_primary'   => (bool) ($data['is_primary'] ?? false),
                'sort_order'   => (int) ($data['sort_order'] ?? $location->sort_order),
                'updated_by'   => $user->id,
            ]);

            TranslationUpserter::upsert(
                $location,
                TranslationUpserter::fromRequest($data, 'translations', self::TRANSLATABLE_FIELDS),
                self::TRANSLATABLE_FIELDS,
            );

            AuditService::log($location, 'updated', $user);

            return $location->fresh('translations', 'esTranslation');
        });
    }

    public function publish(Location $location, User $user): void
    {
        $location->update([
            'status'       => ContentStatus::Published,
            'published_at' => $location->published_at ?? now(),
            'updated_by'   => $user->id,
        ]);

        AuditService::log($location, 'published', $user);
    }

    public function archive(Location $location, User $user): void
    {
        $location->update([
            'status'     => ContentStatus::Archived,
            'updated_by' => $user->id,
        ]);

        AuditService::log($location, 'archived', $user);
    }

    public function delete(Location $location, User $user): void
    {
        $location->update(['deleted_by' => $user->id]);
        AuditService::log($location, 'deleted', $user);
        $location->delete();
    }

    public function restore(Location $location, User $user): void
    {
        $location->restore();
        $location->update([
            'status'     => ContentStatus::Draft,
            'deleted_by' => null,
            'updated_by' => $user->id,
        ]);

        AuditService::log($location, 'restored', $user);
    }

    private function uniqueSlug(string $base, ?int $excludeId = null): string
    {
        $slug = $base;
        $count = 1;

        while (
            Location::withTrashed()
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
