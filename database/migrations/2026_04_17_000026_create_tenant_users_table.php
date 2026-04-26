<?php

/**
 * Pivot user ↔ tenant que define el rol y, si aplica, la sucursal asignada.
 *
 * - `tenant_id` NOT NULL: super-admins NO se registran aquí (su flag está en
 *   `users.is_super_admin`).
 * - `role` valida contra App\Enums\UserRole en aplicación.
 * - `location_id` solo aplica para role=`location_admin`. Para otros roles
 *   debe quedar NULL (validación en aplicación, no en DB).
 *
 * Regla MVP: un usuario regular pertenece a un solo tenant. La constraint
 * unique(tenant_id, user_id) permite que en el futuro un usuario pertenezca
 * a múltiples tenants (con login que ofrezca selector). Mientras esa lógica
 * no exista, AuthController rechaza login si encuentra >1 row para el mismo
 * user_id.
 *
 * Esta migración corre DESPUÉS de locations (000022) porque el FK location_id
 * lo requiere.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_users', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 30);   // owner|admin|editor|viewer|location_admin
            $table->foreignId('location_id')->nullable()
                  ->constrained('locations')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'user_id'], 'tenant_users_unique');
            $table->index('user_id', 'tenant_users_user_idx');   // login lookup
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_users');
    }
};
