<?php

/**
 * Pivot many-to-many tenant ↔ appointment_type. Mismas reglas que
 * tenant_lead_types — ver docblock allá.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_appointment_types', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('appointment_type_id')->constrained('appointment_types')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'appointment_type_id'], 'tenant_appointment_types_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_appointment_types');
    }
};
