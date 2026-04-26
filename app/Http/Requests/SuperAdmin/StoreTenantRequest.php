<?php

namespace App\Http\Requests\SuperAdmin;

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
        return [
            // ── Tenant ────────────────────────────────────────────────────────
            'slug'          => ['required', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/', Rule::unique('tenants', 'slug')],
            'name'          => ['required', 'string', 'max:200'],
            'status'        => ['required', Rule::in(['active', 'suspended', 'cancelled'])],
            'primary_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'accent_color'  => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'logo_url'      => ['nullable', 'url', 'max:500'],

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
            'admin_email.unique'              => 'Ya existe un usuario con ese email.',
            'admin_password.min'              => 'La password del admin debe tener al menos 8 caracteres.',
            'admin_password.confirmed'        => 'La confirmación de password del admin no coincide.',
        ];
    }
}
