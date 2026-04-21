<?php

/**
 * Ajuste de product_prices al schema final de pricing simple.
 *
 * Cambios:
 *   - Renombrar `amount`  → `price_amount`  (nombre semántico explícito)
 *   - Renombrar `set_by`  → `created_by`    (consistencia con auditoría)
 *   - Agregar  `cost_amount` decimal nullable (para margen interno, opcional)
 *   - Agregar  `deleted_at` / `deleted_by`   (soft delete en historial)
 *   - Reemplazar índice (product_id, is_current) por (product_id, is_current, created_at)
 *
 * Regla de negocio en código (garantía en servicio, no en DB):
 *   Solo puede existir UN precio con is_current=true por product_id.
 *   PricingService serializa esto con lockForUpdate() + update all current → false.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Renombrar columnas
        Schema::table('product_prices', function (Blueprint $table): void {
            $table->renameColumn('amount', 'price_amount');
            $table->renameColumn('set_by', 'created_by');
        });

        // 2. Agregar nuevas columnas
        Schema::table('product_prices', function (Blueprint $table): void {
            $table->decimal('cost_amount', 10, 2)->nullable()->after('price_amount');
            $table->softDeletes()->after('notes');
            $table->foreignId('deleted_by')->nullable()->after('deleted_at')
                  ->constrained('users')->nullOnDelete();
        });

        // 3. Reemplazar índice simple por compuesto con created_at
        Schema::table('product_prices', function (Blueprint $table): void {
            $table->dropIndex(['product_id', 'is_current']);
            $table->index(['product_id', 'is_current', 'created_at'], 'product_prices_current_idx');
        });
    }

    public function down(): void
    {
        Schema::table('product_prices', function (Blueprint $table): void {
            $table->dropForeign(['deleted_by']);
            $table->dropColumn(['cost_amount', 'deleted_at', 'deleted_by']);
        });

        Schema::table('product_prices', function (Blueprint $table): void {
            $table->renameColumn('price_amount', 'amount');
            $table->renameColumn('created_by', 'set_by');
        });

        Schema::table('product_prices', function (Blueprint $table): void {
            $table->dropIndex('product_prices_current_idx');
            $table->index(['product_id', 'is_current']);
        });
    }
};
