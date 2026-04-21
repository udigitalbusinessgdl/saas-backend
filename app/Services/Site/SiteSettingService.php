<?php

namespace App\Services\Site;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SiteSettingService
{
    public function upsertGlobal(array $data, User $user): void
    {
        DB::transaction(function () use ($data, $user): void {
            $this->upsert('contact.phone', 'contact', $data['phone'] ?? null, true, 'Teléfono principal del sitio', $user);
            $this->upsert('contact.email', 'contact', $data['email'] ?? null, true, 'Email principal del sitio', $user);
            $this->upsert('contact.whatsapp', 'contact', $data['whatsapp'] ?? null, true, 'WhatsApp principal del sitio', $user);
            $this->upsert('social.links', 'social', $data['social_links'] ?? [], true, 'Redes sociales del sitio', $user);
        });
    }

    public function getGlobalPayload(): array
    {
        $items = SiteSetting::query()
            ->whereIn('key', ['contact.phone', 'contact.email', 'contact.whatsapp', 'social.links'])
            ->get()
            ->keyBy('key');

        return [
            'phone'    => $items->get('contact.phone')?->value,
            'email'    => $items->get('contact.email')?->value,
            'whatsapp' => $items->get('contact.whatsapp')?->value,
            'social'   => $items->get('social.links')?->value ?? [],
        ];
    }

    private function upsert(
        string $key,
        string $group,
        mixed $value,
        bool $isPublic,
        string $description,
        User $user,
    ): void {
        SiteSetting::query()->updateOrCreate(
            ['key' => $key],
            [
                'group'       => $group,
                'value'       => $value,
                'is_public'   => $isPublic,
                'description' => $description,
                'updated_by'  => $user->id,
            ],
        );
    }
}
