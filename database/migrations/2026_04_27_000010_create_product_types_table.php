<?php

/**
 * Tabla de tipos de producto. La gestiona el SUPER-ADMIN, es global
 * (compartida entre tenants). Define qué atributos extra (más allá de los
 * comunes a todo producto: nombre, slug, sku, precio, etc.) tiene un
 * producto del tipo X.
 *
 * `attributes_schema` es un array JSON de definiciones, ej:
 *   [
 *     { "key": "servings", "label": "Porciones", "type": "number", "required": true, ... },
 *     { "key": "allergens", "label": "Alérgenos", "type": "multiselect", "options": [...] }
 *   ]
 *
 * Tipos soportados (validados en aplicación, no en BD):
 *   string, text, number, boolean, date, select, multiselect.
 *
 * Política de borrado: soft delete + bloqueo en application si algún tenant
 * tiene el tipo asignado vía pivot tenant_product_types.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_types', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('label', 120);
            $table->string('singular_label', 80);   // 'pastel'
            $table->string('plural_label', 80);     // 'pasteles'
            $table->text('description')->nullable();
            $table->json('attributes_schema');      // ver docblock arriba
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_types');
    }
};
