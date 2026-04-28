<?php

namespace App\Http\Requests\Admin;

use App\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransitionOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('transition', $this->route('order'));
    }

    public function rules(): array
    {
        return [
            'to'     => ['required', Rule::in(OrderStatus::values())],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
