<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\Tenant;

/**
 * Genera códigos de pickup únicos por tenant.
 *
 * Formato: {TENANT_PREFIX}-{6 chars}, ej. `PA-X7K2QM`.
 * Sin caracteres ambiguos (O/0/I/1/L/l) para evitar errores orales/escritos.
 *
 * Colisión es prácticamente imposible (33^6 ≈ 1.3B combinaciones por tenant)
 * pero validamos contra DB con retry para garantizar.
 */
class PickupCodeGenerator
{
    private const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
    private const CODE_LENGTH = 6;
    private const MAX_RETRIES = 5;

    public function generate(Tenant $tenant): string
    {
        $prefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $tenant->slug), 0, 2)) ?: 'TX';

        for ($attempt = 0; $attempt < self::MAX_RETRIES; $attempt++) {
            $code = $prefix.'-'.$this->randomChars(self::CODE_LENGTH);

            $exists = Order::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('pickup_code', $code)
                ->exists();

            if (! $exists) {
                return $code;
            }
        }

        throw new \RuntimeException('No se pudo generar pickup_code único después de '.self::MAX_RETRIES.' intentos.');
    }

    private function randomChars(int $length): string
    {
        $alphabet = self::ALPHABET;
        $max = strlen($alphabet) - 1;
        $out = '';

        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, $max)];
        }

        return $out;
    }
}
