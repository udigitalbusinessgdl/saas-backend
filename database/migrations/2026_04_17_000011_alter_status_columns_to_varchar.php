<?php

/**
 * Conversión de ENUM a VARCHAR en columnas de status.
 *
 * Decisión: en MySQL se convierte de ENUM a VARCHAR(20) para obtener
 * flexibilidad sin ALTER TYPE bloqueante. La validación de valores vive
 * en los enums PHP ContentStatus.
 *
 * Se usa ->change() del Schema builder (Laravel 11+) para compatibilidad
 * cross-driver (MySQL 8 en producción, SQLite en tests).
 *
 * Afecta: product_categories.status, products.status, promotions.status
 *
 * NOTA: previo a multi-tenant esta migración también convertía users.role.
 * Tras el refactor de roles a tenant_users, ese ALTER ya no aplica.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_categories', function (Blueprint $table): void {
            $table->string('status', 20)->default('draft')->change();
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->string('status', 20)->default('draft')->change();
        });

        Schema::table('promotions', function (Blueprint $table): void {
            $table->string('status', 20)->default('draft')->change();
        });
    }

    public function down(): void
    {
        // Rollback no aplicable; ver nota en up().
    }
};
