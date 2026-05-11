<?php

namespace App\Http\Requests\Concerns;

use App\Support\Locale;

/**
 * Trait que normaliza payloads legacy (campos sueltos) al bag `translations`
 * esperado por las reglas de validación generadas por TranslationRules.
 *
 * Razón: tests, factories y seeders pre-i18n mandan `['name' => '...', 'description' => '...']`.
 * El FormRequest nuevo espera `['translations' => ['es' => ['name' => '...', ...]]]`.
 * Sin esta normalización, el legacy payload fallaría `translations: required`.
 *
 * Uso:
 *   - El FormRequest define `protected function translatableFields(): array`
 *     devolviendo `['name', 'description']`.
 *   - El trait sobreescribe `prepareForValidation()` automáticamente. Si el
 *     FormRequest necesita lógica adicional (ej. StoreProductRequest con
 *     normalización de attributes), define su propio `prepareForValidation()`
 *     y llama explícitamente `$this->normalizeTranslationPayload()` al inicio.
 */
trait NormalizesTranslationPayload
{
    protected function normalizeTranslationPayload(): void
    {
        // Si ya viene el bag, no toques nada.
        if (is_array($this->input('translations'))) {
            return;
        }

        $fields = method_exists($this, 'translatableFields')
            ? $this->translatableFields()
            : [];

        if (empty($fields)) {
            return;
        }

        $bag = [];
        foreach ($fields as $field) {
            if ($this->has($field)) {
                $bag[$field] = $this->input($field);
            }
        }

        if (empty($bag)) {
            return;
        }

        $primary = Locale::tenantDefault();

        $this->merge([
            'translations' => [$primary => $bag],
        ]);
    }
}
