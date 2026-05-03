<?php

namespace App\Http\Requests\Public;

use App\Enums\ContentStatus;
use App\Http\Requests\Concerns\ValidatesDynamicAttributes;
use App\Models\LeadType;
use App\Models\Product;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Captura de lead desde la página pública (CTA en ficha de producto).
 *
 * Campos comunes: product_slug, name, email, phone, message.
 * Campos dinámicos: `attributes` JSON, validados según el `attributes_schema`
 * del lead_type activo del tenant (modelo B: 1 por tenant).
 *
 * Honeypot: `website` toplevel — el controller lo evalúa antes de validar
 * y responde 201 fake sin crear lead.
 *
 * Gating del módulo via middleware `module:leads`.
 */
class StoreLeadRequest extends FormRequest
{
    use ValidatesDynamicAttributes;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normaliza `attributes` contra el schema activo (boolean coerce,
     * multiselect default-to-[], drop unknowns) ANTES de validar.
     */
    protected function prepareForValidation(): void
    {
        $type = $this->resolveLeadType();
        if ($type) {
            $this->normalizeAttributesAgainstSchema($type->attributes_schema ?? []);
        } else {
            // Sin tipo activo: ignoramos cualquier attributes recibido.
            $this->merge(['attributes' => []]);
        }
    }

    public function rules(): array
    {
        $type = $this->resolveLeadType();

        $rules = [
            'product_slug' => ['required', 'string', 'max:160', $this->productBelongsToTenantRule()],
            'name'         => ['required', 'string', 'max:200'],
            'email'        => ['required', 'email', 'max:255'],
            'phone'        => ['required', 'string', 'max:30'],
            'message'      => ['nullable', 'string', 'max:1000'],

            // Honeypot: NO se valida aquí — el controller lo lee antes y
            // responde 200 fake.
            'website'      => ['nullable', 'string', 'max:255'],

            // Attributes: contenedor siempre presente (puede venir vacío).
            // Las reglas dinámicas por key se construyen abajo desde el schema.
            'attributes'   => ['present', 'array'],
        ];

        if ($type) {
            $rules = array_merge($rules, $this->rulesFromSchema($type->attributes_schema ?? []));
        }

        return $rules;
    }

    private function resolveLeadType(): ?LeadType
    {
        $tenant = app()->bound('tenant') ? app('tenant') : null;
        return $tenant?->activeLeadType();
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
