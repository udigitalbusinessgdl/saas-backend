<?php

/**
 * Extiende `users` para soportar el módulo de user management.
 *
 * Cambios:
 *   - SoftDeletes: preservar referencias en audit_logs.user_id, products.created_by, etc.
 *   - first_login_at: marca el primer login exitoso. Define la regla de oro:
 *     mientras IS NULL, los admins pueden resetear la password del user;
 *     cuando IS NOT NULL, solo el user puede cambiar su propia password.
 *   - last_login_at: tracking básico de actividad (útil para soporte).
 *   - password_changed_at: marca cuándo el user cambió su password por
 *     primera vez. Sirve para mostrar el banner sugerencia "cambia tu
 *     password inicial" SOLO mientras IS NULL post-first-login.
 *   - created_by: FK al user que creó este user. NULL para super-admins
 *     creados vía seeder (sin creador). Solo informativo, sin cascade
 *     cuando el creador se borra.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('first_login_at')->nullable()->after('is_super_admin');
            $table->timestamp('last_login_at')->nullable()->after('first_login_at');
            $table->timestamp('password_changed_at')->nullable()->after('last_login_at');
            $table->foreignId('created_by')->nullable()->after('password_changed_at')
                  ->constrained('users')->nullOnDelete();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['created_by']);
            $table->dropColumn(['first_login_at', 'last_login_at', 'password_changed_at', 'created_by']);
            $table->dropSoftDeletes();
        });
    }
};
