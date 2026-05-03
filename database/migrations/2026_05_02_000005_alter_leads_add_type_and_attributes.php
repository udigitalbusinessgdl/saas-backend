<?php

/**
 * Agrega `lead_type_id` (FK) y `attributes` (JSON) a leads.
 *
 * `lead_type_id` es nullable: leads existentes no tienen tipo aún cuando
 * esta migración corre. La migración 000007 los backfilla.
 *
 * `attributes` JSON aparte de `meta`. `meta` queda para datos de auditoría
 * (ip, user_agent, referrer); `attributes` para los valores del schema del
 * tipo. Separación semántica deliberada.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->foreignId('lead_type_id')
                  ->nullable()
                  ->after('product_id')
                  ->constrained('lead_types')
                  ->nullOnDelete();
            $table->json('attributes')->nullable()->after('message');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->dropForeign(['lead_type_id']);
            $table->dropColumn(['lead_type_id', 'attributes']);
        });
    }
};
