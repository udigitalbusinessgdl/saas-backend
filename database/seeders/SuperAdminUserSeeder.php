<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Crea el super-admin inicial del sistema (equipo Udigital).
 *
 * Configuración por variables de entorno:
 *   SUPERADMIN_NAME     → nombre del super-admin
 *   SUPERADMIN_EMAIL    → email de acceso
 *   SUPERADMIN_PASSWORD → contraseña (NUNCA hardcodear en producción)
 *
 * Uso:
 *   php artisan db:seed --class=SuperAdminUserSeeder
 *   php artisan db:seed
 *
 * Idempotente: no crea duplicado si el email ya existe.
 */
class SuperAdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SUPERADMIN_EMAIL', 'super-admin@udigital.mx');

        if (User::where('email', $email)->exists()) {
            $this->command->info("Super-admin ya existe ({$email}). Omitiendo.");

            return;
        }

        User::create([
            'name'           => env('SUPERADMIN_NAME', 'Super Admin Udigital'),
            'email'          => $email,
            'password'       => Hash::make(env('SUPERADMIN_PASSWORD', 'cambia-esta-clave-en-produccion')),
            'is_super_admin' => true,
        ]);

        $this->command->info("Super-admin creado: {$email}");
    }
}
