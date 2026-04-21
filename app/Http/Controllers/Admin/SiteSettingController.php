<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSiteSettingsRequest;
use App\Services\Site\SiteSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SiteSettingController extends Controller
{
    public function __construct(private readonly SiteSettingService $service) {}

    public function edit(): View
    {
        $settings = $this->service->getGlobalPayload();

        return view('admin.settings.edit', compact('settings'));
    }

    public function update(UpdateSiteSettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $this->service->upsertGlobal([
            'phone'       => $validated['phone'] ?? null,
            'email'       => $validated['email'] ?? null,
            'whatsapp'    => $validated['whatsapp'] ?? null,
            'social_links' => array_filter([
                'facebook'  => $validated['facebook'] ?? null,
                'instagram' => $validated['instagram'] ?? null,
                'tiktok'    => $validated['tiktok'] ?? null,
                'youtube'   => $validated['youtube'] ?? null,
                'x'         => $validated['x'] ?? null,
            ]),
        ], $request->user());

        return redirect()->route('admin.settings.edit')->with('success', 'Configuración guardada correctamente.');
    }
}
