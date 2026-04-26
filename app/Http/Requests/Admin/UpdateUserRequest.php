<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $this->user()?->can('update', $target) ?? false;
    }

    public function rules(): array
    {
        $target   = $this->route('user');
        $callerTU = $this->user()->currentTenantUser();
        $allowedRoles = $callerTU?->isOwner() || $this->user()->isSuperAdmin()
            ? UserRole::values()
            : array_diff(UserRole::values(), [UserRole::Owner->value]);

        return [
            'name'  => ['required', 'string', 'max:200'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target?->id)],

            'role'        => ['required', Rule::in($allowedRoles)],
            'location_id' => [
                Rule::requiredIf(fn () => $this->input('role') === UserRole::LocationAdmin->value),
                'nullable',
                'integer',
                Rule::exists('locations', 'id')->where(fn ($q) => $q->where('tenant_id', tenant()->id)),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'location_id.required' => 'Debes seleccionar una sucursal para el rol Encargado de sucursal.',
            'location_id.exists'   => 'La sucursal seleccionada no es válida para este tenant.',
            'role.in'              => 'No tienes permiso para asignar ese rol.',
        ];
    }
}
