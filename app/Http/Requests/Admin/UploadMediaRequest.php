<?php

namespace App\Http\Requests\Admin;

use App\Services\Media\MediaConstraints;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UploadMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\MediaAsset::class);
    }

    public function rules(): array
    {
        return [
            // mimetypes valida por MIME real (no por extensión) para evitar spoofing.
            // El tamaño se valida en withValidator porque depende del tipo (imagen/video).
            'file'       => ['required', 'file', 'mimetypes:'.implode(',', MediaConstraints::allowedMimes())],
            'alt_text'   => ['nullable', 'string', 'max:255'],
            'collection' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            // ── Tenant cap ─────────────────────────────────────────────────
            if (MediaConstraints::tenantHasReachedCap()) {
                $cap = MediaConstraints::MAX_TENANT_MEDIA_ASSETS;
                $v->errors()->add('file',
                    "Tu librería llegó al límite de {$cap} archivos. Elimina alguno antes de subir más.");
                return;
            }

            // ── Tamaño según tipo ──────────────────────────────────────────
            $file = $this->file('file');
            if (! $file) {
                return;
            }

            $mime = $file->getMimeType() ?? '';
            $maxKb = MediaConstraints::maxSizeForMime($mime);

            if ($file->getSize() > $maxKb * 1024) {
                $maxMb = (int) round($maxKb / 1024);
                $type  = MediaConstraints::isVideo($mime) ? 'videos' : 'imágenes';
                $v->errors()->add('file',
                    "El archivo supera el límite de {$maxMb} MB para {$type}.");
            }
        });
    }

    public function attributes(): array
    {
        return [
            'file'       => 'archivo',
            'alt_text'   => 'texto alternativo',
            'collection' => 'colección',
        ];
    }

    public function messages(): array
    {
        return [
            'file.mimetypes' => 'Solo se permiten imágenes (JPG, PNG, WebP, GIF, AVIF) y videos (MP4, WebM, MOV).',
            'file.required'  => 'Debes seleccionar un archivo.',
            'file.file'      => 'El archivo no es válido.',
        ];
    }
}
