<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin()
            || $this->user()?->currentTenantUser()?->canManageUsers()
            || false;
    }

    public function rules(): array
    {
        // Solo owners pueden crear owners. Admin puede crear cualquier rol
        // EXCEPTO owner. Super-admin (via impersonación) actúa como owner
        // del tenant impersonado: puede crear cualquier rol.
        $callerTU = $this->user()->currentTenantUser();
        $allowedRoles = $callerTU?->isOwner() || $this->user()->isSuperAdmin()
            ? UserRole::values()
            : array_diff(UserRole::values(), [UserRole::Owner->value]);

        return [
            'name'  => ['required', 'string', 'max:200'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],

            'role'        => ['required', Rule::in($allowedRoles)],
            'location_id' => [
                Rule::requiredIf(fn () => $this->input('role') === UserRole::LocationAdmin->value),
                'nullable',
                'integer',
                Rule::exists('locations', 'id')->where(fn ($q) => $q->where('tenant_id', tenant()->id)),
            ],

            'password_mode' => ['required', Rule::in(['manual', 'generate'])],
            'password'      => [
                Rule::requiredIf(fn () => $this->input('password_mode') === 'manual'),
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
            'location_id.required' => 'Debes seleccionar una sucursal para el rol Encargado de sucursal.',
            'location_id.exists'   => 'La sucursal seleccionada no es válida para este tenant.',
            'role.in'              => 'No tienes permiso para asignar ese rol.',
            'password.min'         => 'La password debe tener al menos 8 caracteres.',
            'password.confirmed'   => 'La confirmación de password no coincide.',
        ];
    }
}
