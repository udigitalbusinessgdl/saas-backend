<?php

/**
 * Credenciales de pasarela de pago por tenant.
 *
 * Una fila por tenant + provider (de momento solo 'stripe'). Las claves se
 * guardan con `encrypted` cast (APP_KEY based). Si se rota APP_KEY mal, todas
 * las creds quedan inaccesibles — ver ADR 0011.
 *
 * `enabled` permite al tenant deshabilitar el cobro online sin borrar las
 * credenciales (útil mientras prueba o si suspende ventas).
 *
 * `last_validated_at` se setea cuando guardamos las creds tras un test
 * request a Stripe (Account::retrieve). Sirve para mostrar al admin si las
 * creds siguen válidas o si Stripe revocó algo.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_payment_credentials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('provider', 30)->default('stripe');

            // Encrypted via Laravel `encrypted` cast en el modelo.
            $table->text('publishable_key')->nullable();
            $table->text('secret_key')->nullable();
            $table->text('webhook_secret')->nullable();

            $table->boolean('enabled')->default(false);
            $table->timestamp('last_validated_at')->nullable();
            $table->string('account_id', 100)->nullable();    // Stripe acct_xxx (display)

            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'provider']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_payment_credentials');
    }
};
