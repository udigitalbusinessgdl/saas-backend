<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Crea el usuario owner inicial del sistema.
 *
 * Configuración por variables de entorno (con defaults razonables para desarrollo):
 *   OWNER_NAME     → nombre del propietario
 *   OWNER_EMAIL    → email de acceso
 *   OWNER_PASSWORD → contraseña (nunca hardcodear en producción)
 *
 * Uso:
 *   php artisan db:seed --class=OwnerUserSeeder
 *   php artisan db:seed   (vía DatabaseSeeder)
 *
 * Idempotente: no crea duplicado si el email ya existe.
 */
class OwnerUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('OWNER_EMAIL', 'owner@pasteleriaamerica.mx');

        if (User::where('email', $email)->exists()) {
            $this->command->info("Owner ya existe ({$email}). Omitiendo.");
            return;
        }

        User::create([
            'name'     => env('OWNER_NAME', 'Propietario'),
            'email'    => $email,
            'password' => Hash::make(env('OWNER_PASSWORD', 'cambia-esta-clave-en-produccion')),
            'role'     => UserRole::Owner,
        ]);

        $this->command->info("Usuario owner creado: {$email}");
    }
}
