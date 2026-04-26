<?php

/**
 * Tabla de precios con historial e is_current.
 *
 * Schema final: incluye `price_amount`, `cost_amount`, `created_by`, soft delete
 * con `deleted_by`, e índice compuesto `(product_id, is_current, created_at)`
 * para resolver el precio vigente de un producto rápidamente.
 *
 * Regla de negocio en código (garantía en servicio, no en DB):
 *   Solo puede existir UN precio con is_current=true por product_id.
 *   PricingService serializa esto con lockForUpdate() + update all current → false.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_prices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('product_id')
                  ->constrained('products')
                  ->cascadeOnDelete();
            $table->decimal('price_amount', 10, 2);
            $table->decimal('cost_amount', 10, 2)->nullable();
            $table->char('currency_code', 3)->default('MXN');
            $table->boolean('is_current')->default(false);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()
                  ->constrained('users')
                  ->nullOnDelete();
            $table->timestamps();

            // Búsqueda rápida del precio actual por producto + ordenado por fecha
            $table->index(['product_id', 'is_current', 'created_at'], 'product_prices_current_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_prices');
    }
};
