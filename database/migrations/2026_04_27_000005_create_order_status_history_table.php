<?php

/**
 * Historial de transiciones de estado por pedido.
 *
 * Cada cambio de estado deja un row con quién lo hizo (nullable si fue
 * sistema, ej. webhook de Stripe), cuándo, y razón opcional (especialmente
 * útil para refunds y cancelaciones).
 *
 * `from_status` es nullable porque la creación inicial no tiene estado
 * previo.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_status_history', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();

            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);

            $table->foreignId('user_id')->nullable()
                  ->constrained('users')->nullOnDelete();
            $table->string('reason', 500)->nullable();

            $table->timestamp('created_at');

            $table->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_history');
    }
};
