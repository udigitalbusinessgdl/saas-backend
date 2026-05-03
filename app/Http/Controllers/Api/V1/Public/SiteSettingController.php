<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;

class SiteSettingController extends Controller
{
    public function index(): JsonResponse
    {
        $settings = SiteSetting::query()
            ->where('is_public', true)
            ->whereIn('key', [
                'contact.phone',
                'contact.email',
                'contact.whatsapp',
                'social.links',
                'visibility.flags',
            ])
            ->get()
            ->keyBy('key');

        // value is cast as array: scalar strings come back as strings after json_decode.
        $phone    = $this->scalarOrNull($settings->get('contact.phone')?->value);
        $email    = $this->scalarOrNull($settings->get('contact.email')?->value);
        $whatsapp = $this->scalarOrNull($settings->get('contact.whatsapp')?->value);
        $social   = $this->socialLinks($settings->get('social.links')?->value);
        $flags    = $this->visibilityFlags($settings->get('visibility.flags')?->value);

        // El frontend usa `enabled_modules` para decidir si renderiza CTAs
        // (botón de lead en ficha de producto, sección de citas, etc.). Solo
        // exponemos la lista de slugs — no leakeamos detalles del admin.
        $tenant = app()->bound('tenant') ? app('tenant') : null;
        $enabledModules = $tenant?->enabled_modules ?? [];
        $enabledModules = is_array($enabledModules) ? array_values($enabledModules) : [];

        // Schemas de los tipos activos de lead y cita. El frontend los usa
        // para renderizar los inputs dinámicos del form público. Devolvemos
        // null cuando el módulo está apagado o el tenant no tiene tipo
        // asignado — el frontend interpreta null como "solo campos comunes".
        $leadFormSchema        = $this->resolveSchema($tenant, 'leads');
        $appointmentFormSchema = $this->resolveSchema($tenant, 'appointments');

        return response()->json([
            'data' => [
                'phone'                   => $phone,
                'email'                   => $email,
                'whatsapp'                => $whatsapp,
                'social'                  => $social,
                'visibility_flags'        => $flags,
                'enabled_modules'         => $enabledModules,
                'lead_form_schema'        => $leadFormSchema,
                'appointment_form_schema' => $appointmentFormSchema,
            ],
        ]);
    }

    /**
     * Devuelve el schema sanitizado del tipo activo del tenant para `$module`,
     * o null si el módulo no está habilitado o no hay tipo asignado. Limpia
     * keys internas (options_text si quedaran) y normaliza shape para el
     * frontend.
     */
    private function resolveSchema(?\App\Models\Tenant $tenant, string $module): ?array
    {
        if (! $tenant || ! in_array($module, $tenant->enabled_modules ?? [], true)) {
            return null;
        }

        $type = $module === 'leads'
            ? $tenant->activeLeadType()
            : $tenant->activeAppointmentType();

        if (! $type) {
            return null;
        }

        return collect($type->attributes_schema ?? [])
            ->map(function (array $def): array {
                $out = [
                    'key'      => $def['key']      ?? '',
                    'label'    => $def['label']    ?? '',
                    'type'     => $def['type']     ?? 'string',
                    'required' => ! empty($def['required']),
                ];
                if (! empty($def['help']))  $out['help']  = $def['help'];
                if (! empty($def['group'])) $out['group'] = $def['group'];
                if (! empty($def['options']) && is_array($def['options'])) {
                    $out['options'] = array_values(array_map(fn ($o) => [
                        'value' => $o['value'] ?? '',
                        'label' => $o['label'] ?? '',
                    ], $def['options']));
                }
                return $out;
            })
            ->values()
            ->all();
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    /** Returns a scalar string or null. Rejects arrays/objects. */
    private function scalarOrNull(mixed $value): ?string
    {
        if ($value === null || is_array($value)) {
            return null;
        }

        $str = (string) $value;

        return $str !== '' ? $str : null;
    }

    /**
     * Returns a stable social links object with known keys, all nullable.
     * Accepts associative array from DB or null.
     */
    private function socialLinks(mixed $value): object
    {
        $keys = ['facebook', 'instagram', 'tiktok', 'youtube', 'x'];
        $data = is_array($value) ? $value : [];

        $social = [];
        foreach ($keys as $key) {
            $v = $data[$key] ?? null;
            $social[$key] = ($v && is_string($v) && $v !== '') ? $v : null;
        }

        return (object) $social;
    }

    /**
     * Returns a stable visibility flags object (booleans).
     */
    private function visibilityFlags(mixed $value): object
    {
        $keys = ['phone', 'email', 'whatsapp', 'facebook', 'instagram', 'tiktok', 'youtube', 'x'];
        $data = is_array($value) ? $value : [];

        $flags = [];
        foreach ($keys as $key) {
            $flags[$key] = (bool) ($data[$key] ?? true);
        }

        return (object) $flags;
    }
}
