<?php

/**
 * Multi-idioma — opt-in por tenant.
 *
 * - `supported_locales` (JSON): subset de los locales del sistema
 *   (config/locales.php). Tenants existentes quedan en `["es"]`. Tenants
 *   bilingües se actualizan a `["es","en"]` desde super-admin.
 * - `default_locale` (CHAR(5)): primario del tenant. Usado por la API pública
 *   como fallback cuando el `?lang=` pedido no es soportado por el tenant.
 *
 * Ver ADR 0017.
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
            $table->json('supported_locales')->nullable()->after('settings');
            $table->char('default_locale', 5)->default('es')->after('supported_locales');
        });

        // Backfill: tenants existentes usan ["es"] como único locale.
        DB::table('tenants')
            ->whereNull('supported_locales')
            ->update(['supported_locales' => json_encode(['es'])]);
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn(['supported_locales', 'default_locale']);
        });
    }
};
