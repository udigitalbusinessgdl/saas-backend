<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeder principal del sistema.
 *
 * En producción solo se ejecutan los seeders base (super-admin + tenant demo).
 * En desarrollo se pueden descomentar seeders adicionales de demo data.
 *
 * Comandos:
 *   php artisan db:seed              → datos base
 *   php artisan migrate:fresh --seed → reinicio completo + datos base
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SuperAdminUserSeeder::class,
            ProductTypeSeeder::class,   // antes de tenant: el tenant demo se asigna a un tipo.
            DemoTenantSeeder::class,
        ]);
    }
}
