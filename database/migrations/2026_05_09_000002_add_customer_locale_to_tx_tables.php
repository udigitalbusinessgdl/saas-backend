<?php

/**
 * Locale del cliente final (end-user) en transacciones.
 *
 * El frontend público pasa `customer_locale` al crear order/lead/appointment.
 * Se persiste para mandar el email transaccional en ese idioma. Si null
 * (cliente legacy o frontend que no lo manda), se cae a tenant.default_locale.
 *
 * Ver ADR 0017 §3.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->char('customer_locale', 5)->nullable()->after('customer_phone');
        });

        Schema::table('leads', function (Blueprint $table): void {
            $table->char('customer_locale', 5)->nullable();
        });

        Schema::table('appointments', function (Blueprint $table): void {
            $table->char('customer_locale', 5)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders',       fn (Blueprint $t) => $t->dropColumn('customer_locale'));
        Schema::table('leads',        fn (Blueprint $t) => $t->dropColumn('customer_locale'));
        Schema::table('appointments', fn (Blueprint $t) => $t->dropColumn('customer_locale'));
    }
};
