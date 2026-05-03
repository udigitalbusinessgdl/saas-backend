<?php

/**
 * Tabla de tipos de lead. Global, gestionada por SUPER-ADMIN. Define qué
 * atributos extra (más allá de los comunes a todo lead: name, email, phone,
 * message, product_id) tiene un lead del tipo X.
 *
 * `attributes_schema` es un array JSON de definiciones, mismo shape que en
 * product_types:
 *   [
 *     { "key": "presupuesto",     "label": "Presupuesto",      "type": "number", "required": false, ... },
 *     { "key": "ciudad_interes",  "label": "Ciudad de interés", "type": "select", "options": [...] }
 *   ]
 *
 * Tipos soportados (validados en aplicación, no en BD):
 *   string, text, number, boolean, date, select, multiselect.
 *
 * A diferencia de product_types, `attributes_schema` puede ser vacío `[]`:
 * un tenant puede usar solo los campos comunes sin campos dinámicos extra.
 *
 * Política de borrado: soft delete + bloqueo en application si algún tenant
 * tiene el tipo asignado vía pivot tenant_lead_types o si hay leads creados
 * con este tipo.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_types', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('label', 120);
            $table->string('singular_label', 80);
            $table->string('plural_label', 80);
            $table->text('description')->nullable();
            $table->json('attributes_schema');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_types');
    }
};
