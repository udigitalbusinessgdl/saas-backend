<?php

/**
 * Vincula citas a leads (cuando la cita se generó desde un lead).
 *
 * Una cita puede venir de dos orígenes:
 *  - Form público "Solicitar cita" → lead_id NULL
 *  - Acción "Generar cita" desde un lead → lead_id apunta al lead origen
 *
 * Si el lead se borra, la cita sobrevive con lead_id NULL (mismo patrón
 * que `leads.product_id` y `orders.location_id`) — el histórico se preserva.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->foreignId('lead_id')
                ->nullable()
                ->after('tenant_id')
                ->constrained('leads')
                ->nullOnDelete();

            $table->index(['tenant_id', 'lead_id']);
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropIndex(['tenant_id', 'lead_id']);
            $table->dropConstrainedForeignId('lead_id');
        });
    }
};
