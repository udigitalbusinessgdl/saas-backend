<?php

/**
 * Tabla de leads (CRM).
 *
 * Un lead siempre nace ligado a un producto: el cliente está interesado
 * en algo concreto (una casa, una asesoría, un servicio). El producto
 * puede borrarse después; en ese caso el lead sobrevive con
 * `product_id = null` para preservar el histórico.
 *
 * Estados: new → contacted → qualified → won/lost (transiciones manuales
 * desde el admin del tenant, no desde el cliente final).
 *
 * `meta` JSON guarda IP, user_agent y referrer para debugging y anti-spam.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();

            $table->string('name', 200);
            $table->string('email', 255);
            $table->string('phone', 30);
            $table->text('message')->nullable();

            $table->string('status', 20)->default('new'); // new|contacted|qualified|won|lost
            $table->timestamp('contacted_at')->nullable();
            $table->foreignId('contacted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->json('meta')->nullable(); // ip, user_agent, referrer

            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
