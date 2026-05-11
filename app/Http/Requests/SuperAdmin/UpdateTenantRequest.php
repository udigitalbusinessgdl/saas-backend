<?php

namespace App\Http\Requests\SuperAdmin;

use App\Services\Tenant\TenantBrandingService;
use App\Support\Locale;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    /**
     * Compat: si el form no envía supported_locales/default_locale (formularios
     * legacy o tests), preservar los valores actuales del tenant.
     */
    protected function prepareForValidation(): void
    {
        $tenant = $this->route('tenant');
        if (! $tenant) {
            return;
        }

        $defaults = [];
        if (! $this->has('supported_locales')) {
            $defaults['supported_locales'] = $tenant->supportedLocalesList();
        }
        if (! $this->has('default_locale')) {
            $defaults['default_locale'] = $tenant->default_locale ?: Locale::default();
        }

        if (! empty($defaults)) {
            $this->merge($defaults);
        }
    }

    public function rules(): array
    {
        $tenantId          = $this->route('tenant')?->id;
        $allowedModules    = array_keys(config('modules.modules', []));
        $allowedCurrencies = config('currencies.supported', ['MXN']);
        $allowedLocales    = Locale::codes();

        return [
            // El slug es identificador estable. Permitimos editarlo solo con cuidado:
            // afecta header X-Tenant-Slug del React, paths R2, etc.
            'slug'             => ['required', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/',
                                   Rule::unique('tenants', 'slug')->ignore($tenantId)],
            'name'             => ['required', 'string', 'max:200'],
            'status'           => ['required', Rule::in(['active', 'suspended', 'cancelled'])],
            'primary_color'    => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'accent_color'     => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'default_currency' => ['required', Rule::in($allowedCurrencies)],
            'product_type_ids'   => ['nullable', 'array'],
            'product_type_ids.*' => ['integer', Rule::exists('product_types', 'id')],

            'lead_type_id'        => ['nullable', 'integer', Rule::exists('lead_types', 'id')],
            'appointment_type_id' => ['nullable', 'integer', Rule::exists('appointment_types', 'id')],

            'logo_file' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp,svg',
                'max:'.(int) (TenantBrandingService::MAX_BYTES / 1024),
            ],

            // Si llega `remove_logo=1` Y `logo_file`, el upload prevalece —
            // no se borra primero para evitar dejar al tenant sin logo si el
            // upload falla a mitad de proceso.
            'remove_logo' => ['nullable', 'boolean'],

            'enabled_modules'   => ['nullable', 'array'],
            'enabled_modules.*' => ['string', Rule::in($allowedModules)],

            // ── Idiomas (i18n) ────────────────────────────────────────────────
            // Quitar un locale del array ES soft: las traducciones existentes
            // se conservan en DB; la API y el admin dejan de mostrarlas.
            // Si se vuelve a agregar, los datos reaparecen intactos.
            'supported_locales'   => ['required', 'array', 'min:1'],
            'supported_locales.*' => ['string', Rule::in($allowedLocales)],
            'default_locale'      => ['required', 'string', Rule::in($allowedLocales)],
        ];
    }

    /**
     * Validación cruzada: `default_locale` debe ser uno de los
     * `supported_locales`.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $supported = $this->input('supported_locales', []);
            $primary   = $this->input('default_locale');

            if ($primary && is_array($supported) && ! in_array($primary, $supported, true)) {
                $v->errors()->add('default_locale',
                    'El idioma primario debe estar incluido en los idiomas soportados.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'slug.regex'                 => 'El slug solo admite minúsculas, números y guiones.',
            'primary_color.regex'        => 'El color primario debe ser hex tipo #RRGGBB.',
            'accent_color.regex'         => 'El color acento debe ser hex tipo #RRGGBB.',
            'logo_file.mimes'            => 'El logo debe ser JPG, PNG, WebP o SVG.',
            'logo_file.max'              => 'El logo excede el tamaño máximo de 2 MB.',
            'enabled_modules.*.in'       => 'Uno de los módulos seleccionados no existe.',
            'supported_locales.required' => 'Selecciona al menos un idioma soportado.',
            'supported_locales.min'      => 'El tenant debe soportar al menos un idioma.',
            'supported_locales.*.in'     => 'Uno de los idiomas seleccionados no es válido.',
            'default_locale.in'          => 'El idioma primario seleccionado no es válido.',
        ];
    }
}
