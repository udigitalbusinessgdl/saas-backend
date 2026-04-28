<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\ProductType;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Crea el tenant demo Pastelería América + usuario admin asignado.
 *
 * Configuración por variables de entorno:
 *   DEMO_TENANT_ADMIN_NAME     → nombre del tenant admin
 *   DEMO_TENANT_ADMIN_EMAIL    → email de acceso
 *   DEMO_TENANT_ADMIN_PASSWORD → contraseña
 *
 * Slug del tenant es estable: 'pasteleria-america'. Cambiarlo es breaking
 * (afecta header X-Tenant-Slug del sitio React, paths R2 futuros, etc.).
 *
 * Idempotente: si tenant o admin ya existen, los reusa sin duplicar.
 */
class DemoTenantSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::firstOrCreate(
            ['slug' => 'pasteleria-america'],
            [
                'name'          => 'Pastelería América',
                'status'        => 'active',
                'primary_color' => '#7c2d12',   // burnt-orange (placeholder editable)
                'accent_color'  => '#f59e0b',
            ],
        );

        $this->command->info("Tenant demo: {$tenant->slug} (id={$tenant->id})");

        $email = env('DEMO_TENANT_ADMIN_EMAIL', 'admin@pasteleriaamerica.mx');

        $adminUser = User::firstOrCreate(
            ['email' => $email],
            [
                'name'           => env('DEMO_TENANT_ADMIN_NAME', 'Admin Pastelería América'),
                'password'       => Hash::make(env('DEMO_TENANT_ADMIN_PASSWORD', 'cambia-esta-clave-en-produccion')),
                'is_super_admin' => false,
            ],
        );

        TenantUser::firstOrCreate(
            [
                'tenant_id' => $tenant->id,
                'user_id'   => $adminUser->id,
            ],
            [
                'role' => UserRole::Admin->value,
            ],
        );

        $this->command->info("Tenant admin asignado: {$email} → {$tenant->slug}");

        // Asignar tipo "cake" al tenant demo (sembrado por ProductTypeSeeder).
        // syncWithoutDetaching: idempotente — si ya está, no duplica.
        if ($cakeType = ProductType::where('slug', 'cake')->first()) {
            $tenant->productTypes()->syncWithoutDetaching([$cakeType->id]);
            $this->command->info("ProductType '{$cakeType->slug}' asignado al tenant demo.");
        }
    }
}
