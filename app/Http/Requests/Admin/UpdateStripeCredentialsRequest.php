<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStripeCredentialsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageIntegrations', \App\Models\Order::class);
    }

    public function rules(): array
    {
        return [
            // Test keys empiezan con sk_test_/pk_test_, live con sk_live_/pk_live_.
            // No validamos prefijo en regex porque Stripe podría cambiar formato;
            // validamos contra Stripe API en el controller.
            'publishable_key' => ['required', 'string', 'max:200'],
            'secret_key'      => ['required', 'string', 'max:200'],
            'webhook_secret'  => ['nullable', 'string', 'max:200'],
            'enabled'         => ['nullable', 'boolean'],
        ];
    }
}
