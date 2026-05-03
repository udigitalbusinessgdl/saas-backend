<?php

namespace App\Http\Requests\Public;

use App\Http\Requests\Concerns\ValidatesDynamicAttributes;
use App\Models\AppointmentType;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Solicitud de cita desde la página pública (form independiente, no atado
 * a producto).
 *
 * Campos comunes: name, email, phone, topic, requested_at.
 * Campos dinámicos: `attributes` JSON, validados según el schema del
 * appointment_type activo del tenant (modelo B: 1 por tenant).
 *
 * Gating del módulo via middleware `module:appointments`.
 */
class StoreAppointmentRequest extends FormRequest
{
    use ValidatesDynamicAttributes;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $type = $this->resolveAppointmentType();
        if ($type) {
            $this->normalizeAttributesAgainstSchema($type->attributes_schema ?? []);
        } else {
            $this->merge(['attributes' => []]);
        }
    }

    public function rules(): array
    {
        $type = $this->resolveAppointmentType();

        $rules = [
            'name'         => ['required', 'string', 'max:200'],
            'email'        => ['required', 'email', 'max:255'],
            'phone'        => ['required', 'string', 'max:30'],
            'topic'        => ['nullable', 'string', 'max:300'],
            'requested_at' => ['required', 'date', 'after:now'],

            'website'      => ['nullable', 'string', 'max:255'],

            'attributes'   => ['present', 'array'],
        ];

        if ($type) {
            $rules = array_merge($rules, $this->rulesFromSchema($type->attributes_schema ?? []));
        }

        return $rules;
    }

    private function resolveAppointmentType(): ?AppointmentType
    {
        $tenant = app()->bound('tenant') ? app('tenant') : null;
        return $tenant?->activeAppointmentType();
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
