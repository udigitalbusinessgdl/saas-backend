<?php

/**
 * Agrega `default_currency` a tenants. Pre-llena el selector de moneda del
 * form de producto. Default 'MXN' (mercado base actual).
 *
 * Currencies soportadas en MVP: MXN, USD, EUR (ver config('currencies')).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->char('default_currency', 3)->default('MXN')->after('accent_color');
        });

        // Backfill explícito para tenants existentes (default solo aplica a
        // INSERT, no a rows previos en MySQL).
        DB::table('tenants')->whereNull('default_currency')->update(['default_currency' => 'MXN']);
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn('default_currency');
        });
    }
};
