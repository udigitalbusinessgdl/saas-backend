<?php

/**
 * Items del pedido con SNAPSHOTS de producto.
 *
 * `product_id` es nullable: si el producto se borra después, el pedido
 * histórico sigue siendo legible.
 *
 * Snapshot de nombre y precio porque productos cambian. El pedido del año
 * pasado debe verse exactamente como estaba al momento de la compra.
 *
 * `unit_price_cents` y `line_total_cents` siempre en centavos.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()
                  ->constrained('products')->nullOnDelete();

            // Snapshots (product_id puede ser null)
            $table->string('product_name_snapshot', 200);
            $table->string('product_slug_snapshot', 200)->nullable();
            $table->unsignedBigInteger('unit_price_cents');

            $table->unsignedSmallInteger('quantity');
            $table->unsignedBigInteger('line_total_cents');

            $table->timestamps();

            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
