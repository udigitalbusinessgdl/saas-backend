<?php

namespace App\Http\Requests\SuperAdmin;

use App\Services\Tenant\TenantBrandingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    public function rules(): array
    {
        $allowedModules    = array_keys(config('modules.modules', []));
        $allowedCurrencies = config('currencies.supported', ['MXN']);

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

    public function messages(): array
    {
        return [
            'slug.regex'                      => 'El slug solo admite minúsculas, números y guiones.',
            'primary_color.regex'             => 'El color primario debe ser hex tipo #RRGGBB.',
            'accent_color.regex'              => 'El color acento debe ser hex tipo #RRGGBB.',
            'logo_file.mimes'                 => 'El logo debe ser JPG, PNG, WebP o SVG.',
            'logo_file.max'                   => 'El logo excede el tamaño máximo de 2 MB.',
            'enabled_modules.*.in'            => 'Uno de los módulos seleccionados no existe.',
            'admin_email.unique'              => 'Ya existe un usuario con ese email.',
            'admin_password.min'              => 'La password del admin debe tener al menos 8 caracteres.',
            'admin_password.confirmed'        => 'La confirmación de password del admin no coincide.',
        ];
    }
}
