<?php

namespace App\Http\Requests\SuperAdmin;

use App\Services\Tenant\TenantBrandingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    public function rules(): array
    {
        $tenantId          = $this->route('tenant')?->id;
        $allowedModules    = array_keys(config('modules.modules', []));
        $allowedCurrencies = config('currencies.supported', ['MXN']);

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
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex'           => 'El slug solo admite minúsculas, números y guiones.',
            'primary_color.regex'  => 'El color primario debe ser hex tipo #RRGGBB.',
            'accent_color.regex'   => 'El color acento debe ser hex tipo #RRGGBB.',
            'logo_file.mimes'      => 'El logo debe ser JPG, PNG, WebP o SVG.',
            'logo_file.max'        => 'El logo excede el tamaño máximo de 2 MB.',
            'enabled_modules.*.in' => 'Uno de los módulos seleccionados no existe.',
        ];
    }
}
