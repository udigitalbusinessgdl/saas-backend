<?php

/**
 * Tabla de tipos de cita. Global, gestionada por SUPER-ADMIN. Define qué
 * atributos extra (más allá de los comunes a toda cita: name, email, phone,
 * topic, requested_at) tiene una cita del tipo X.
 *
 * Mismo shape que lead_types y product_types — ver docblock de
 * 2026_05_02_000001_create_lead_types_table.php.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_types', function (Blueprint $table): void {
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
        Schema::dropIfExists('appointment_types');
    }
};
