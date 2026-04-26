<?php

namespace App\Http\Requests\SuperAdmin;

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
        $tenantId = $this->route('tenant')?->id;

        return [
            // El slug es identificador estable. Permitimos editarlo solo con cuidado:
            // afecta header X-Tenant-Slug del React, paths R2, etc.
            'slug'          => ['required', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/',
                                Rule::unique('tenants', 'slug')->ignore($tenantId)],
            'name'          => ['required', 'string', 'max:200'],
            'status'        => ['required', Rule::in(['active', 'suspended', 'cancelled'])],
            'primary_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'accent_color'  => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'logo_url'      => ['nullable', 'url', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex'          => 'El slug solo admite minúsculas, números y guiones.',
            'primary_color.regex' => 'El color primario debe ser hex tipo #RRGGBB.',
            'accent_color.regex'  => 'El color acento debe ser hex tipo #RRGGBB.',
        ];
    }
}
