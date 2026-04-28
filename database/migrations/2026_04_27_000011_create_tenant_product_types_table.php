<?php

/**
 * Pivot many-to-many tenant ↔ product_type.
 *
 * Un tenant puede tener varios tipos de producto asignados (ej. una tienda
 * que vende pasteles + galletas, cada uno con sus propios atributos).
 *
 * Política de desasignación: si el tenant tiene productos con un tipo dado,
 * NO se puede desasignar ese tipo (validación en aplicación).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_product_types', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('product_type_id')->constrained('product_types')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'product_type_id'], 'tenant_product_types_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_product_types');
    }
};
