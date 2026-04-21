<?php

/**
 * Agrega deleted_by y user tracking a entidades operativas principales.
 *
 * Decisión: deleted_at (SoftDeletes) ya existía. deleted_by registra quién
 * ejecutó el soft delete, complementando la auditoría en audit_logs.
 *
 * También agrega created_by / updated_by a products y product_categories
 * para trazabilidad editorial, siguiendo el patrón ya establecido en promotions.
 *
 * Regla: el servicio de aplicación es responsable de setear deleted_by
 * antes de llamar $model->delete(). La DB no lo garantiza por trigger.
 *
 * Entidades afectadas:
 *   - products          → + created_by, updated_by, deleted_by
 *   - product_categories → + created_by, updated_by, deleted_by
 *   - promotions        → + deleted_by (created_by/updated_by ya existen)
 *   - media_assets      → + deleted_by
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->foreignId('created_by')->nullable()->after('image_path')
                  ->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')
                  ->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->after('deleted_at')
                  ->constrained('users')->nullOnDelete();
        });

        Schema::table('product_categories', function (Blueprint $table): void {
            $table->foreignId('created_by')->nullable()->after('published_at')
                  ->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')
                  ->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->after('deleted_at')
                  ->constrained('users')->nullOnDelete();
        });

        Schema::table('promotions', function (Blueprint $table): void {
            $table->foreignId('deleted_by')->nullable()->after('deleted_at')
                  ->constrained('users')->nullOnDelete();
        });

        Schema::table('media_assets', function (Blueprint $table): void {
            $table->foreignId('deleted_by')->nullable()->after('deleted_at')
                  ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            $table->dropForeign(['deleted_by']);
            $table->dropColumn(['created_by', 'updated_by', 'deleted_by']);
        });

        Schema::table('product_categories', function (Blueprint $table): void {
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            $table->dropForeign(['deleted_by']);
            $table->dropColumn(['created_by', 'updated_by', 'deleted_by']);
        });

        Schema::table('promotions', function (Blueprint $table): void {
            $table->dropForeign(['deleted_by']);
            $table->dropColumn('deleted_by');
        });

        Schema::table('media_assets', function (Blueprint $table): void {
            $table->dropForeign(['deleted_by']);
            $table->dropColumn('deleted_by');
        });
    }
};
