<?php

namespace App\Services\Translation;

use App\Support\Locale;
use Illuminate\Database\Eloquent\Model;

/**
 * Upsert genérico de traducciones para cualquier modelo con relación
 * `translations()` (HasMany al modelo *Translation con columna `lang_code`).
 *
 * Espera el formato del componente <x-admin.translatable-tabs>:
 *   [
 *     'es' => ['name' => 'Pastel', 'description' => '...'],
 *     'en' => ['name' => 'Cake',   'description' => '...'],
 *   ]
 *
 * Comportamiento:
 *   - Itera sólo locales soportados por el tenant activo.
 *   - Filtra columnas a las explícitamente permitidas (`$allowedFields`) para
 *     evitar mass-assignment de columnas no traducibles.
 *   - Borra entradas vacías opcionales (locale secundario sin contenido) para
 *     que el fallback al primario se active limpiamente; mantiene el primario
 *     siempre que tenga al menos un campo.
 *   - Idempotente: usar updateOrCreate por (parent, lang_code).
 */
class TranslationUpserter
{
    /**
     * @param  array<string, array<string, mixed>>  $translations
     * @param  array<int, string>  $allowedFields  Lista de columnas traducibles permitidas.
     */
    public static function upsert(Model $model, array $translations, array $allowedFields): void
    {
        $tenantLocales = Locale::tenantSupported();
        $primary       = Locale::tenantDefault();

        foreach ($tenantLocales as $code) {
            $payload = $translations[$code] ?? [];

            // Sanitizar: sólo columnas permitidas, sin keys foráneas.
            $payload = array_intersect_key($payload, array_flip($allowedFields));

            // Trim de strings para detectar "vacíos" reales.
            foreach ($payload as $k => $v) {
                if (is_string($v)) {
                    $payload[$k] = trim($v);
                }
            }

            $isEmpty = self::isPayloadEmpty($payload);

            if ($isEmpty && $code !== $primary) {
                // Locale secundario vacío → borrar para activar fallback al primario.
                $model->translations()->where('lang_code', $code)->delete();
                continue;
            }

            if ($isEmpty && $code === $primary) {
                // Primario vacío → no insertar registro fantasma. Validación del
                // FormRequest debió haberlo bloqueado; aquí defendemos.
                continue;
            }

            $model->translations()->updateOrCreate(
                ['lang_code' => $code],
                $payload,
            );
        }
    }

    /**
     * Convierte un payload del componente (`translations[locale][field]`) en
     * el array esperado por upsert().
     *
     * Compatibilidad legacy: si el payload viene con campos sueltos
     * (`name`, `description`, etc.) en lugar del bag `translations`, los
     * envuelve en `[primary_locale => {fields}]`. Esto mantiene seeders,
     * factories y tests pre-i18n funcionando sin cambio.
     *
     * @param  array<int, string>  $legacyFields  Campos a recoger del payload
     *                                            si no hay `translations` (compat).
     */
    public static function fromRequest(array $validated, string $key = 'translations', array $legacyFields = []): array
    {
        if (isset($validated[$key]) && is_array($validated[$key])) {
            return $validated[$key];
        }

        if (empty($legacyFields)) {
            return [];
        }

        $primary = \App\Support\Locale::tenantDefault();
        $bag     = [];

        foreach ($legacyFields as $field) {
            if (array_key_exists($field, $validated)) {
                $bag[$field] = $validated[$field];
            }
        }

        return $bag ? [$primary => $bag] : [];
    }

    /**
     * Obtiene el valor "primario" de un campo traducible para usos auxiliares
     * (slug autogenerado, fallback de displays). Estrategia:
     *
     *   1. translations[tenant.default_locale][$field]
     *   2. Cualquier locale que tenga el campo
     *   3. data[$field] legacy (compatibilidad con tests/seeders viejos)
     *   4. null
     *
     * Devuelve string vacío como null para que `Str::slug('')` no falle.
     */
    public static function primaryValue(array $data, string $field): ?string
    {
        $primary = \App\Support\Locale::tenantDefault();
        $bag     = $data['translations'] ?? null;

        if (is_array($bag)) {
            $primaryValue = $bag[$primary][$field] ?? null;
            if (is_string($primaryValue) && $primaryValue !== '') {
                return $primaryValue;
            }
            foreach ($bag as $payload) {
                $candidate = $payload[$field] ?? null;
                if (is_string($candidate) && $candidate !== '') {
                    return $candidate;
                }
            }
        }

        $legacy = $data[$field] ?? null;

        return is_string($legacy) && $legacy !== '' ? $legacy : null;
    }

    /** @param  array<string, mixed>  $payload */
    private static function isPayloadEmpty(array $payload): bool
    {
        foreach ($payload as $v) {
            if (is_array($v)) {
                if (! empty($v)) {
                    return false;
                }
                continue;
            }
            if ($v !== null && $v !== '' && $v !== false) {
                return false;
            }
        }

        return true;
    }
}
