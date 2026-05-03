<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;

class ImportTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        // El acceso al endpoint ya está gateado por el middleware super-admin.
        return true;
    }

    public function rules(): array
    {
        return [
            // 5 MB cubre exports razonables; productos viajan como URLs (texto),
            // no como blobs, así que el JSON es liviano incluso con 100 productos.
            'payload'        => ['required', 'file', 'mimetypes:application/json,text/plain', 'max:5120'],

            // Solo necesarios si el tenant del JSON aún no existe en este entorno.
            // El servicio valida en runtime y lanza excepción clara si faltan.
            'admin_email'    => ['nullable', 'email', 'max:255'],
            'admin_name'     => ['nullable', 'string', 'max:255'],
            'admin_password' => ['nullable', 'string', 'min:8', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'payload.required'  => 'Selecciona el archivo JSON exportado del tenant.',
            'payload.file'      => 'El archivo no es válido.',
            'payload.mimetypes' => 'El archivo debe ser JSON.',
            'payload.max'       => 'El archivo excede 5 MB.',
        ];
    }
}
