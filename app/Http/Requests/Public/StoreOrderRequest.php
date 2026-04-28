<?php

namespace App\Http\Requests\Public;

use App\Enums\ContentStatus;
use App\Models\Location;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // checkout invitado, sin auth
    }

    public function rules(): array
    {
        return [
            'customer_email'  => ['required', 'email', 'max:200'],
            'customer_name'   => ['required', 'string', 'max:200'],
            'customer_phone'  => ['required', 'string', 'max:30'],
            'location_id'     => ['required', 'integer', Rule::exists('locations', 'id')->where('status', ContentStatus::Published->value)],
            'pickup_at'       => ['required', 'date', 'after:now'],
            'notes'           => ['nullable', 'string', 'max:250'],
            'items'           => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity'   => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            // pickup_at debe caer dentro del horario de la sucursal y en slots de 30min.
            if ($v->errors()->hasAny(['pickup_at', 'location_id'])) {
                return;
            }

            $pickupAt = \Carbon\Carbon::parse($this->input('pickup_at'));
            if ((int) $pickupAt->minute % 30 !== 0 || $pickupAt->second !== 0) {
                $v->errors()->add('pickup_at', 'La hora de recolección debe ser un slot de 30 minutos (ej. 10:00, 10:30).');
            }
        });
    }
}
