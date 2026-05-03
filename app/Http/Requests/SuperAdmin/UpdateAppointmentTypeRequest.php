<?php

namespace App\Http\Requests\SuperAdmin;

use App\Http\Requests\Concerns\PreparesAttributesSchema;
use App\Models\AppointmentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAppointmentTypeRequest extends FormRequest
{
    use PreparesAttributesSchema;

    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->cleanAttributesSchema();
    }

    public function rules(): array
    {
        $typeId = $this->route('appointment_type')?->id;

        return [
            'slug'           => ['required', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/',
                                 Rule::unique('appointment_types', 'slug')->ignore($typeId)],
            'label'          => ['required', 'string', 'max:120'],
            'singular_label' => ['required', 'string', 'max:80'],
            'plural_label'   => ['required', 'string', 'max:80'],
            'description'    => ['nullable', 'string', 'max:5000'],

            'attributes_schema'                   => ['present', 'array'],
            'attributes_schema.*.key'             => ['required', 'string', 'max:60', 'regex:/^[a-z][a-z0-9_]*$/', 'distinct',
                                                      Rule::notIn(AppointmentType::RESERVED_ATTRIBUTE_KEYS)],
            'attributes_schema.*.label'           => ['required', 'string', 'max:120'],
            'attributes_schema.*.type'            => ['required', Rule::in(AppointmentType::SUPPORTED_ATTRIBUTE_TYPES)],
            'attributes_schema.*.required'        => ['boolean'],
            'attributes_schema.*.help'            => ['nullable', 'string', 'max:300'],
            'attributes_schema.*.group'           => ['nullable', 'string', 'max:60'],
            'attributes_schema.*.options'         => ['nullable', 'array'],
            'attributes_schema.*.options.*.value' => ['required_with:attributes_schema.*.options.*.label', 'string', 'max:60'],
            'attributes_schema.*.options.*.label' => ['required_with:attributes_schema.*.options.*.value', 'string', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex'                       => 'El slug solo admite minúsculas, números y guiones.',
            'attributes_schema.*.key.regex'    => 'El identificador del atributo solo admite minúsculas, números y guion bajo, y debe empezar con letra.',
            'attributes_schema.*.key.distinct' => 'Los identificadores de atributos deben ser únicos dentro del tipo.',
            'attributes_schema.*.key.not_in'   => 'Ese identificador está reservado por el sistema. Usa otro nombre.',
        ];
    }
}
