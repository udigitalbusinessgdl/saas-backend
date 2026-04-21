<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SetCurrentPriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('publish', $this->route('product'));
    }

    public function rules(): array
    {
        return [
            'price_amount'  => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'cost_amount'   => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'currency_code' => ['nullable', 'string', 'size:3'],
            'notes'         => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'price_amount'  => 'precio',
            'cost_amount'   => 'costo',
            'currency_code' => 'moneda',
            'notes'         => 'notas',
        ];
    }

    public function messages(): array
    {
        return [
            'price_amount.min' => 'El precio debe ser mayor a cero.',
        ];
    }
}
