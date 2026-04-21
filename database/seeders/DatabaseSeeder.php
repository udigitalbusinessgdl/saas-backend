<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeder principal del sistema.
 *
 * En producción, solo se ejecutan los seeders base (OwnerUserSeeder).
 * En desarrollo, se puede descomentar la creación de datos de prueba.
 *
 * Comandos:
 *   php artisan db:seed              → solo datos base
 *   php artisan migrate:fresh --seed → reinicio completo + datos base
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── Datos base obligatorios ───────────────────────────────────────────
        $this->call([
            OwnerUserSeeder::class,
        ]);

        // ── Datos de desarrollo (descomentar si se necesitan) ─────────────────
        // $this->call([
        //     DemoProductsSeeder::class,
        //     DemoCategoriesSeeder::class,
        // ]);
    }
}
