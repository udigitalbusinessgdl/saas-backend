<?php

/**
 * Convierte tenant_users.role de VARCHAR a ENUM nativo MySQL.
 *
 * Decisión: validación a nivel DB además de la del enum PHP UserRole.
 * Trade-off conocido: agregar un nuevo rol requiere ALTER TABLE bloqueante,
 * pero los roles de MVP están cerrados (owner/admin/editor/viewer/location_admin).
 *
 * Si en el futuro se requieren roles dinámicos, revertir a varchar y mover
 * la fuente de verdad a una tabla `roles`.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ALTER COLUMN a ENUM. MySQL convierte automáticamente los valores
        // existentes si todos coinciden con la lista permitida.
        DB::statement(
            "ALTER TABLE tenant_users
             MODIFY role ENUM('owner', 'admin', 'editor', 'viewer', 'location_admin') NOT NULL"
        );
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE tenant_users MODIFY role VARCHAR(30) NOT NULL");
    }
};
