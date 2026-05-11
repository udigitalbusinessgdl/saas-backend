<?php

namespace App\Support;

/**
 * Helper estático para resolver locales del SaaS.
 *
 * Centraliza el conocimiento de "qué locales existen" y "cuál es el activo".
 * Cualquier código que necesite saber esto debe pasar por acá; nunca leer
 * config('locales.*') directamente desde la lógica de negocio.
 */
class Locale
{
    /** @return array<string, array{label: string, native: string}> */
    public static function supported(): array
    {
        return config('locales.supported', []);
    }

    /** @return array<int, string>  Códigos de locale soportados, ordenados. */
    public static function codes(): array
    {
        return array_keys(self::supported());
    }

    public static function isSupported(string $code): bool
    {
        return array_key_exists($code, self::supported());
    }

    /** Locale por defecto del sistema (no del tenant). */
    public static function default(): string
    {
        return config('locales.default', config('app.fallback_locale', 'es'));
    }

    /** Etiqueta legible (en español) de un locale. Útil para UI del admin. */
    public static function labelFor(string $code): string
    {
        return self::supported()[$code]['label'] ?? strtoupper($code);
    }

    /** Etiqueta nativa (en su propio idioma). Útil para selectores públicos. */
    public static function nativeFor(string $code): string
    {
        return self::supported()[$code]['native'] ?? strtoupper($code);
    }

    /**
     * Resuelve el locale primario del tenant activo. Cae al default del
     * sistema si no hay tenant en el contexto (CLI, jobs sin tenant binding).
     */
    public static function tenantDefault(): string
    {
        if (app()->bound('tenant')) {
            $primary = app('tenant')->default_locale ?? null;
            if ($primary && self::isSupported($primary)) {
                return $primary;
            }
        }

        return self::default();
    }

    /**
     * Locales que el tenant activo soporta (subset de los del sistema).
     * Si no hay tenant o el tenant no tiene `supported_locales`, devuelve
     * sólo el default del sistema (modo conservador).
     *
     * @return array<int, string>
     */
    public static function tenantSupported(): array
    {
        if (app()->bound('tenant')) {
            $tenant = app('tenant');
            $list   = $tenant->supported_locales ?? null;

            if (is_array($list) && ! empty($list)) {
                // Filtrar por seguridad contra los soportados a nivel sistema.
                return array_values(array_intersect($list, self::codes()));
            }
        }

        return [self::default()];
    }
}
