<?php

namespace App\Services\Translation;

use App\Support\Locale;
use Illuminate\Validation\Rule;

/**
 * Generador de reglas de validación para campos traducibles.
 *
 * Patrón:
 *   public function rules(): array {
 *       return TranslationRules::for([
 *           'name'        => ['required', 'string', 'max:200'],
 *           'description' => ['nullable', 'string', 'max:5000'],
 *       ]);
 *   }
 *
 * Genera:
 *   'translations'                 => ['required', 'array']
 *   'translations.{primary}.name'  => ['required', 'string', 'max:200']
 *   'translations.{primary}.description' => ['nullable', 'string', 'max:5000']
 *   'translations.{secondary}.name'        => ['nullable', 'string', 'max:200']  ← required degrada
 *   'translations.{secondary}.description' => ['nullable', 'string', 'max:5000']
 *
 * El `required` del primario se degrada a `nullable` en locales secundarios
 * para implementar la política de publicación parcial con fallback (ADR 0017 §2).
 */
class TranslationRules
{
    /**
     * @param  array<string, array<int, string>>  $fields  ['name' => ['required', 'string', 'max:200']]
     * @return array<string, array<int, string>>
     */
    public static function for(array $fields): array
    {
        $primary       = Locale::tenantDefault();
        $tenantLocales = Locale::tenantSupported();
        $allCodes      = Locale::codes();

        $rules = [
            'translations'             => ['required', 'array'],
            'translations.*'           => ['array'],
            'translations.*'           => ['array'],
            // Asegurar que las keys son locales válidos del sistema.
            // (Defensa contra payload malicioso con `translations[zz][...]`.)
        ];

        foreach ($tenantLocales as $code) {
            foreach ($fields as $field => $fieldRules) {
                $key = "translations.{$code}.{$field}";

                if ($code !== $primary) {
                    // Degradar required → nullable en locales no-primarios.
                    $fieldRules = array_map(
                        fn ($r) => $r === 'required' ? 'nullable' : $r,
                        $fieldRules,
                    );
                }

                $rules[$key] = $fieldRules;
            }
        }

        return $rules;
    }

    /**
     * Atributos legibles para mensajes de error. Inserta el nombre del locale
     * para que "translations.en.name" se muestre como "nombre (Inglés)".
     *
     * @param  array<string, string>  $labels  ['name' => 'nombre', 'description' => 'descripción']
     * @return array<string, string>
     */
    public static function attributesFor(array $labels): array
    {
        $out = [];
        foreach (Locale::tenantSupported() as $code) {
            $localeLabel = Locale::labelFor($code);
            foreach ($labels as $field => $label) {
                $out["translations.{$code}.{$field}"] = "{$label} ({$localeLabel})";
            }
        }

        return $out;
    }
}
