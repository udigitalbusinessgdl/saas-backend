<?php

namespace App\Http\Requests\Admin;

use App\Models\Lead;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validación para "Generar cita desde lead".
 *
 * Reglas:
 *  - El usuario debe poder hacer `update` en el lead (mismo permiso que
 *    transiciones de status — quien puede mover el lead puede agendar).
 *  - El status del lead debe permitir scheduling (Contacted o Qualified).
 *  - `requested_at` debe ser futuro.
 *  - `topic` opcional, igual que en Appointment normal.
 */
class ScheduleAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('lead'));
    }

    public function rules(): array
    {
        return [
            'requested_at' => ['required', 'date', 'after:now'],
            'topic'        => ['nullable', 'string', 'max:300'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            /** @var Lead|null $lead */
            $lead = $this->route('lead');
            if (! $lead) {
                return;
            }

            if (! $lead->status->canScheduleAppointment()) {
                $v->errors()->add('status',
                    "No se puede agendar una cita desde el estado '{$lead->status->label()}'.");
            }

            if ($lead->appointment !== null) {
                $v->errors()->add('lead',
                    'Este lead ya tiene una cita generada.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'requested_at.required' => 'Tienes que indicar fecha y hora para la cita.',
            'requested_at.after'    => 'La fecha de la cita debe ser futura.',
        ];
    }
}
