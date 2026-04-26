<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResetSuperAdminPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (! $this->user()?->isSuperAdmin()) {
            return false;
        }

        $target = $this->route('user');

        // Regla de oro: solo si el target nunca se logueó.
        return $target && ! $target->hasLoggedIn();
    }

    public function rules(): array
    {
        return [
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
}
