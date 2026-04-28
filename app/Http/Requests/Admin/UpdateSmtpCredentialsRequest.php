<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSmtpCredentialsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageIntegrations', \App\Models\Order::class);
    }

    public function rules(): array
    {
        return [
            'host'         => ['required', 'string', 'max:200'],
            'port'         => ['required', 'integer', 'between:1,65535'],
            'encryption'   => ['required', Rule::in(['tls', 'ssl', 'none'])],
            'username'     => ['required', 'string', 'max:200'],
            'password'     => ['nullable', 'string', 'max:200'],   // nullable: keep current si vacío
            'from_address' => ['required', 'email', 'max:200'],
            'from_name'    => ['nullable', 'string', 'max:200'],
            'enabled'      => ['nullable', 'boolean'],
        ];
    }
}
