<?php

/**
 * Counter atómico para generar order_number sin race conditions.
 *
 * Una fila por (tenant_id, year). UPDATE atómico con UPSERT garantiza
 * que dos requests concurrentes no obtengan el mismo número.
 *
 * Formato resultante: `{TENANT_PREFIX}-{YEAR}-{NNNNNN}` ej `PA-2026-000123`.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_counters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_counters');
    }
};
