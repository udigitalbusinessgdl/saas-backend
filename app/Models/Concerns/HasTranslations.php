<?php

namespace App\Models\Concerns;

use App\Support\Locale;
use Illuminate\Database\Eloquent\Model;

/**
 * Trait para modelos con tabla `*_translations` asociada.
 *
 * Provee métodos para resolver la traducción del locale activo con fallback
 * al primario del tenant. Reemplaza el patrón legacy `->esTranslation` para
 * código nuevo (las relaciones esTranslation se preservan por
 * compatibilidad con vistas existentes).
 *
 * Requisito del modelo:
 *   - Definir la relación `translations()` (HasMany al modelo *Translation).
 *   - Las traducciones deben tener columna `lang_code`.
 *
 * Asume que `translations` puede no estar eager-loaded; si no lo está, se
 * carga lazy (y queda cacheado en la relación).
 */
trait HasTranslations
{
    /**
     * Devuelve la traducción del locale dado (o del activo si null) o null
     * si no existe ni siquiera la del primario del tenant.
     *
     * Estrategia:
     *   1. Intenta el locale pedido.
     *   2. Si no existe, cae al `tenant.default_locale`.
     *   3. Si tampoco, cae al `app.fallback_locale`.
     *   4. Si nada, devuelve la primera traducción disponible (último recurso).
     *   5. Si no hay ninguna, null.
     */
    public function translation(?string $locale = null): ?Model
    {
        $locale = $locale ?: app()->getLocale();

        $translations = $this->translations;
        if ($translations->isEmpty()) {
            return null;
        }

        $byCode = $translations->keyBy('lang_code');

        return $byCode->get($locale)
            ?? $byCode->get(Locale::tenantDefault())
            ?? $byCode->get(config('app.fallback_locale', 'es'))
            ?? $translations->first();
    }

    /**
     * Atajo para leer un atributo de la traducción resuelta. Devuelve
     * `$default` si no hay traducción o la columna no existe.
     */
    public function translatedAttribute(string $attribute, ?string $locale = null, mixed $default = null): mixed
    {
        $t = $this->translation($locale);

        return $t?->getAttribute($attribute) ?? $default;
    }

    /** ¿Existe traducción exacta (sin fallback) para el locale dado? */
    public function hasTranslation(string $locale): bool
    {
        return $this->translations->contains('lang_code', $locale);
    }

    /**
     * Locales que el tenant declara soportar pero que esta entidad no tiene
     * todavía. Útil para indicadores "ES ✓ EN ✗" en listados admin.
     *
     * @return array<int, string>
     */
    public function missingLocales(): array
    {
        $supported = Locale::tenantSupported();
        $existing  = $this->translations->pluck('lang_code')->all();

        return array_values(array_diff($supported, $existing));
    }
}
