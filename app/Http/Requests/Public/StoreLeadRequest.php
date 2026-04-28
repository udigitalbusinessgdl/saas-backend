<?php

namespace App\Http\Requests\Public;

use App\Enums\ContentStatus;
use App\Models\Product;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Captura de lead desde la página pública (CTA en ficha de producto).
 *
 * Campos:
 *   - product_slug: requerido. Debe pertenecer al tenant del header
 *     X-Tenant-Slug y estar publicado.
 *   - name, email, phone: requeridos.
 *   - message: opcional, max 1000.
 *   - website: HONEYPOT — campo invisible que el cliente NO debe llenar.
 *     Si llega no-vacío, el controller responde 200 fake sin crear lead.
 *
 * Authorization: pública. El gating del módulo se hace via middleware
 * `module:leads` aplicado a la ruta.
 */
class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_slug' => ['required', 'string', 'max:160', $this->productBelongsToTenantRule()],
            'name'         => ['required', 'string', 'max:200'],
            'email'        => ['required', 'email', 'max:255'],
            'phone'        => ['required', 'string', 'max:30'],
            'message'      => ['nullable', 'string', 'max:1000'],

            // Honeypot: NO se valida aquí — el controller lo lee antes y
            // responde 200 fake. Lo dejamos en el request payload para que
            // el cliente pueda enviarlo sin error de "campo no permitido".
            'website'      => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'product_slug.required' => 'Falta indicar el producto.',
            'name.required'         => 'El nombre es obligatorio.',
            'email.required'        => 'El email es obligatorio.',
            'email.email'           => 'El email no tiene un formato válido.',
            'phone.required'        => 'El teléfono es obligatorio.',
        ];
    }

    /**
     * Closure rule: el producto debe existir, ser del tenant del request
     * y estar publicado. Devolvemos mensaje genérico para no leak info.
     */
    private function productBelongsToTenantRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $tenant = app()->bound('tenant') ? app('tenant') : null;
            if (! $tenant) {
                $fail('No se pudo resolver el tenant.');
                return;
            }

            $exists = Product::where('tenant_id', $tenant->id)
                ->where('slug', $value)
                ->where('status', ContentStatus::Published)
                ->exists();

            if (! $exists) {
                $fail('Producto no disponible.');
            }
        };
    }
}
