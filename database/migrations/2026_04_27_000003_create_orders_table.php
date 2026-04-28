<?php

/**
 * Pedidos. Pickup-only por sucursal.
 *
 * Customer es invitado: snapshot de email/nombre/teléfono. NO hay FK a users
 * porque los compradores no se registran (ver ADR 0009).
 *
 * `pickup_code` se genera al confirmar pago (no antes), para evitar que un
 * cliente con el código intente recoger sin haber pagado.
 *
 * `order_number` formato: `PA-2026-000001` por tenant + año (atomico via
 * tabla order_counters).
 *
 * Money en centavos (BIGINT). NUNCA float. Stripe lo hace así nativamente.
 *
 * Ver ADR 0009 para estados (pending_payment → paid → preparing →
 * ready_for_pickup → picked_up → cancelled / refunded / payment_failed).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('order_number', 30);
            $table->string('pickup_code', 20)->nullable();      // se genera al pagar

            // Customer (snapshot, sin registro)
            $table->string('customer_email', 200);
            $table->string('customer_name', 200);
            $table->string('customer_phone', 30);

            // Pickup
            $table->foreignId('location_id')->constrained('locations');
            $table->timestamp('pickup_at');                     // slot exacto

            // Estado
            $table->string('status', 30)->default('pending_payment');

            // Dinero (centavos MXN — no multi-currency en MVP)
            $table->unsignedBigInteger('subtotal_cents');
            $table->unsignedBigInteger('tax_cents')->default(0);
            $table->unsignedBigInteger('total_cents');
            $table->string('currency', 3)->default('MXN');

            // Stripe
            $table->string('payment_intent_id', 100)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->string('refund_reason', 500)->nullable();

            // Cliente notes
            $table->string('notes', 250)->nullable();

            // Audit
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['tenant_id', 'order_number'], 'orders_tenant_number_unique');
            $table->unique(['tenant_id', 'pickup_code'], 'orders_tenant_pickup_unique');
            $table->index(['tenant_id', 'status', 'pickup_at'], 'orders_tenant_status_pickup_idx');
            $table->index('payment_intent_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
