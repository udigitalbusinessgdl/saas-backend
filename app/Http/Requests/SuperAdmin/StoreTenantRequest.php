<?php

namespace App\Http\Requests\SuperAdmin;

use App\Services\Tenant\TenantBrandingService;
use App\Support\Locale;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    /**
     * Si no llega `supported_locales` en el payload, asumir solo el primario
     * (mono-idioma). Si no llega `default_locale`, usar el del sistema.
     * Esto permite mantener formularios legacy y tests sin romper.
     */
    protected function prepareForValidation(): void
    {
        $defaults = [];

        if (! $this->has('default_locale')) {
            $defaults['default_locale'] = Locale::default();
        }

        if (! $this->has('supported_locales')) {
            $defaults['supported_locales'] = [$this->input('default_locale', Locale::default())];
        }

        if (! empty($defaults)) {
            $this->merge($defaults);
        }
    }

    public function rules(): array
    {
        $allowedModules    = array_keys(config('modules.modules', []));
        $allowedCurrencies = config('currencies.supported', ['MXN']);
        $allowedLocales    = Locale::codes();

        return [
            // ── Tenant ────────────────────────────────────────────────────────
            'slug'             => ['required', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/', Rule::unique('tenants', 'slug')],
            'name'             => ['required', 'string', 'max:200'],
            'status'           => ['required', Rule::in(['active', 'suspended', 'cancelled'])],
            'primary_color'    => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'accent_color'     => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'default_currency' => ['required', Rule::in($allowedCurrencies)],
            'product_type_ids'   => ['nullable', 'array'],
            'product_type_ids.*' => ['integer', Rule::exists('product_types', 'id')],

            // Tipo único activo por tenant (modelo B). La pivot soporta N:N,
            // pero la UI/regla restringe a 1 tipo seleccionable por módulo.
            'lead_type_id'        => ['nullable', 'integer', Rule::exists('lead_types', 'id')],
            'appointment_type_id' => ['nullable', 'integer', Rule::exists('appointment_types', 'id')],

            // Logo: archivo subido al bucket R2. Las reglas image+mimes cubren
            // jpg/png/webp/svg; el TenantBrandingService valida una segunda vez
            // como defensa en profundidad.
            'logo_file'     => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp,svg',
                'max:'.(int) (TenantBrandingService::MAX_BYTES / 1024),
            ],

            // Módulos habilitados. Array de slugs del catálogo. Vacío permitido
            // (un tenant solo con dashboard). Slugs desconocidos se rechazan.
            'enabled_modules'   => ['nullable', 'array'],
            'enabled_modules.*' => ['string', Rule::in($allowedModules)],

            // ── Idiomas (i18n) ────────────────────────────────────────────────
            // `supported_locales`: subset del catálogo del sistema. Mínimo 1.
            // `default_locale`: el primario (fallback API y locale del admin).
            //   Validación cruzada en withValidator(): debe estar en supported_locales.
            'supported_locales'   => ['required', 'array', 'min:1'],
            'supported_locales.*' => ['string', Rule::in($allowedLocales)],
            'default_locale'      => ['required', 'string', Rule::in($allowedLocales)],

            // ── Admin inicial (auto-creado al crear el tenant) ────────────────
            'admin_name'          => ['required', 'string', 'max:200'],
            'admin_email'         => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'admin_password_mode' => ['required', Rule::in(['manual', 'generate'])],
            'admin_password'      => [
                Rule::requiredIf(fn () => $this->input('admin_password_mode') === 'manual'),
                'nullable',
                'string',
                'min:8',
                'confirmed',
            ],
        ];
    }

    /**
     * Validación cruzada: `default_locale` debe ser uno de los
     * `supported_locales`. Si no lo es, no podríamos servir el fallback
     * primario en la API ni el chrome admin coherente.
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
            'slug.regex'                      => 'El slug solo admite minúsculas, números y guiones.',
            'primary_color.regex'             => 'El color primario debe ser hex tipo #RRGGBB.',
            'accent_color.regex'              => 'El color acento debe ser hex tipo #RRGGBB.',
            'logo_file.mimes'                 => 'El logo debe ser JPG, PNG, WebP o SVG.',
            'logo_file.max'                   => 'El logo excede el tamaño máximo de 2 MB.',
            'enabled_modules.*.in'            => 'Uno de los módulos seleccionados no existe.',
            'supported_locales.required'      => 'Selecciona al menos un idioma soportado.',
            'supported_locales.min'           => 'El tenant debe soportar al menos un idioma.',
            'supported_locales.*.in'          => 'Uno de los idiomas seleccionados no es válido.',
            'default_locale.in'               => 'El idioma primario seleccionado no es válido.',
            'admin_email.unique'              => 'Ya existe un usuario con ese email.',
            'admin_password.min'              => 'La password del admin debe tener al menos 8 caracteres.',
            'admin_password.confirmed'        => 'La confirmación de password del admin no coincide.',
        ];
    }
}
