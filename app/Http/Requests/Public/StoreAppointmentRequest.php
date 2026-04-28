<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Solicitud de cita desde la página pública (form independiente, no atado
 * a producto).
 *
 * Campos:
 *   - name, email, phone: requeridos.
 *   - topic: opcional, max 300.
 *   - requested_at: requerido. Fecha y hora propuesta por el cliente.
 *     Debe ser fecha futura. NO valida disponibilidad — eso requiere
 *     integración con calendar (fase 2).
 *   - website: HONEYPOT.
 *
 * Gating del módulo via middleware `module:appointments`.
 */
class StoreAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'         => ['required', 'string', 'max:200'],
            'email'        => ['required', 'email', 'max:255'],
            'phone'        => ['required', 'string', 'max:30'],
            'topic'        => ['nullable', 'string', 'max:300'],
            'requested_at' => ['required', 'date', 'after:now'],

            'website'      => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'         => 'El nombre es obligatorio.',
            'email.required'        => 'El email es obligatorio.',
            'email.email'           => 'El email no tiene un formato válido.',
            'phone.required'        => 'El teléfono es obligatorio.',
            'requested_at.required' => 'La fecha tentativa es obligatoria.',
            'requested_at.date'     => 'La fecha tentativa no tiene un formato válido.',
            'requested_at.after'    => 'La fecha tentativa debe ser futura.',
        ];
    }
}
