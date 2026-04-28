<?php

/**
 * Backfill: agrega `leads` y `appointments` a `enabled_modules` de cada
 * tenant existente. Idempotente — si ya están en la lista, no se duplican.
 *
 * Política consistente con el sprint pasado: módulos nuevos se backfillean
 * encendidos para tenants existentes; el super-admin desactiva si no aplica
 * para esa vertical.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $newModules = ['leads', 'appointments'];

        DB::table('tenants')->orderBy('id')->each(function ($tenant) use ($newModules): void {
            $current = json_decode($tenant->enabled_modules ?? '[]', true);
            if (! is_array($current)) {
                $current = [];
            }

            $merged = array_values(array_unique(array_merge($current, $newModules)));

            // Solo escribimos si hay cambio (evita updates innecesarios).
            if ($merged !== $current) {
                DB::table('tenants')
                    ->where('id', $tenant->id)
                    ->update(['enabled_modules' => json_encode($merged)]);
            }
        });
    }

    public function down(): void
    {
        // Migración de datos no se revierte.
    }
};
