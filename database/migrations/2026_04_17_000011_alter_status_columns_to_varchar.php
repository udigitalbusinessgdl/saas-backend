<?php

/**
 * Conversión de ENUM a VARCHAR en columnas de status y role.
 *
 * Decisión: en MySQL se convierte de ENUM a VARCHAR(20) para obtener
 * flexibilidad sin ALTER TYPE bloqueante. La validación de valores vive
 * en los enums PHP ContentStatus y UserRole.
 *
 * Se usa ->change() del Schema builder (Laravel 11+) para compatibilidad
 * cross-driver (MySQL 8 en producción, SQLite en tests).
 *
 * Afecta: product_categories.status, products.status, promotions.status, users.role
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

        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 20)->default('editor')->change();
        });
    }

    public function down(): void
    {
        // En un rollback real hacia MySQL se podría restaurar el ENUM,
        // pero dado que los datos pueden contener 'viewer' u otros valores
        // nuevos, se deja como varchar en el down también para evitar
        // truncado de datos.
        // Si se necesita rollback estricto, ejecutar manualmente.
    }
};
