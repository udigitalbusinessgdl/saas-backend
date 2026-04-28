<?php

/**
 * Tabla de citas (CRM).
 *
 * Independiente de productos. El cliente solicita una reunión con fecha
 * tentativa y un asunto opcional. El admin del tenant decide si la marca
 * como `completed` o `cancelled` en MVP — el flujo de aceptar/rechazar
 * con notificación al cliente queda diferido (ver crm-future-suggestions.md).
 *
 * `requested_at` es la fecha y hora que el cliente solicitó. NO valida
 * disponibilidad — eso requiere integración con calendar (fase 2).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();

            $table->string('name', 200);
            $table->string('email', 255);
            $table->string('phone', 30);
            $table->string('topic', 300)->nullable();

            $table->dateTime('requested_at');

            $table->string('status', 20)->default('pending'); // pending|completed|cancelled

            // `decided_at` y `decided_by` se llenan al transicionar status.
            // En MVP solo se pueden marcar como completed/cancelled; el flujo
            // de confirmar/rechazar con correo al cliente es fase 2.
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('decision_note')->nullable();

            $table->json('meta')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'requested_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
