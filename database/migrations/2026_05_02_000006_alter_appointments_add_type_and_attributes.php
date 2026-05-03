<?php

/**
 * Agrega `appointment_type_id` (FK) y `attributes` (JSON) a appointments.
 * Mismo razonamiento que en alter_leads — ver docblock allá.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->foreignId('appointment_type_id')
                  ->nullable()
                  ->after('tenant_id')
                  ->constrained('appointment_types')
                  ->nullOnDelete();
            $table->json('attributes')->nullable()->after('topic');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropForeign(['appointment_type_id']);
            $table->dropColumn(['appointment_type_id', 'attributes']);
        });
    }
};
