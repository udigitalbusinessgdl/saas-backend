<?php

/**
 * Mejora de audit_logs con before_json y after_json explícitos.
 *
 * Decisión: en lugar de un único campo `meta` libre, separar en
 *   - before_json: estado del registro ANTES de la acción
 *   - after_json:  estado del registro DESPUÉS de la acción
 * Esto facilita diffs, rollbacks manuales y auditorías legibles.
 *
 * El campo `meta` se conserva para datos auxiliares/contextuales
 * que no sean estado antes/después (ej. IP, user_agent, request_id).
 *
 * Mejora de índice: (auditable_type, auditable_id) → añade created_at
 * para soportar consultas filtradas por fecha sobre el historial.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->json('before_json')->nullable()->after('action');
            $table->json('after_json')->nullable()->after('before_json');

            // Mejorar índice con created_at para consultas filtradas por rango de fecha
            $table->dropIndex(['auditable_type', 'auditable_id']);
            $table->index(['auditable_type', 'auditable_id', 'created_at'], 'audit_logs_entity_date_idx');
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropColumn(['before_json', 'after_json']);
            $table->dropIndex('audit_logs_entity_date_idx');
            $table->index(['auditable_type', 'auditable_id']);
        });
    }
};
