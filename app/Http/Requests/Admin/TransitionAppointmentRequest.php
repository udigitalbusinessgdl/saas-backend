<?php

namespace App\Http\Requests\Admin;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TransitionAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('appointment'));
    }

    public function rules(): array
    {
        return [
            'status'        => ['required', Rule::in(AppointmentStatus::values())],
            'decision_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            /** @var Appointment|null $appointment */
            $appointment = $this->route('appointment');
            if (! $appointment) {
                return;
            }

            $target  = AppointmentStatus::from((string) $this->input('status'));
            $allowed = $appointment->status->allowedTransitionsFromAdmin();

            if (! in_array($target, $allowed, true)) {
                $v->errors()->add('status',
                    "Transición no permitida desde '{$appointment->status->label()}' a '{$target->label()}'.");
            }
        });
    }
}
