<?php

/**
 * Idempotencia de webhooks de Stripe.
 *
 * Stripe puede entregar el mismo evento N veces (timeout, retry). Si no
 * deduplicamos: pagos marcados N veces, emails duplicados, refunds
 * dobles.
 *
 * Estrategia: antes de procesar, INSERT del event_id con UNIQUE constraint.
 * Si ya existe, salimos sin hacer nada (event ya procesado).
 *
 * `tenant_id` no participa del unique porque Stripe genera event_id
 * globalmente único.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('processed_webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()
                  ->constrained('tenants')->nullOnDelete();
            $table->string('provider', 30)->default('stripe');
            $table->string('event_id', 100);
            $table->string('event_type', 100)->nullable();
            $table->timestamp('processed_at');

            $table->unique(['provider', 'event_id'], 'webhook_provider_event_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('processed_webhook_events');
    }
};
