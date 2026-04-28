<?php

/**
 * Agrega `enabled_modules` a tenants para gating granular de módulos.
 *
 * Modelo: array JSON de slugs de módulo. El catálogo de slugs vive en
 * config/modules.php. La columna NO es nullable post-backfill — un tenant
 * sin valor explícito se interpreta como "ningún módulo habilitado" (modo
 * seguro). Toda creación de tenant debe escribir un array, aunque sea vacío.
 *
 * Backfill: tenants existentes reciben TODOS los módulos habilitados, según
 * la lista hardcoded de esta migración (snapshot del catálogo al 2026-04-27).
 * Si después se agregan módulos nuevos, no se backfillean automáticamente —
 * cada nuevo módulo debe documentarse en su propia migración o tarea.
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
            $table->json('enabled_modules')->nullable()->after('settings');
        });

        // Snapshot del catálogo al momento de esta migración. Backfill: todos
        // los tenants existentes reciben todos los módulos habilitados.
        $allModules = [
            'orders', 'promotions', 'integrations',
            'categories', 'products', 'locations',
            'media', 'users',
            'portal_settings', 'galleries', 'blog_posts', 'testimonials', 'collaborators',
        ];

        DB::table('tenants')->update([
            'enabled_modules' => json_encode($allModules),
        ]);
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn('enabled_modules');
        });
    }
};
