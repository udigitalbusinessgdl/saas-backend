<?php

/**
 * Pivot many-to-many tenant ↔ lead_type.
 *
 * MVP (modelo B): aunque la tabla soporta N:N, la regla de negocio actual
 * permite UN solo lead_type activo por tenant. La validación se hace en
 * aplicación (TenantController + UI). Si en el futuro migramos al modelo A
 * (lead_type por product_type) o a multi-tipo, la tabla ya soporta N:N sin
 * cambios.
 *
 * Política de desasignación: si el tenant tiene leads con un tipo dado, NO
 * se puede desasignar ese tipo (validación en aplicación).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_lead_types', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('lead_type_id')->constrained('lead_types')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'lead_type_id'], 'tenant_lead_types_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_lead_types');
    }
};
