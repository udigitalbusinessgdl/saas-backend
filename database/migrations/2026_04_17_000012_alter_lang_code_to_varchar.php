<?php

/**
 * Cambio de CHAR(2) a VARCHAR(10) en columnas lang_code.
 *
 * VARCHAR(10) permite tags BCP-47 completos (es-MX, en-US, pt-BR).
 * Se usa ->change() para compatibilidad cross-driver (MySQL 8 y SQLite).
 *
 * Afecta: product_category_translations, product_translations, promotion_translations.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_category_translations', function (Blueprint $table): void {
            $table->string('lang_code', 10)->change();
        });

        Schema::table('product_translations', function (Blueprint $table): void {
            $table->string('lang_code', 10)->change();
        });

        Schema::table('promotion_translations', function (Blueprint $table): void {
            $table->string('lang_code', 10)->change();
        });
    }

    public function down(): void
    {
        Schema::table('product_category_translations', function (Blueprint $table): void {
            $table->char('lang_code', 2)->change();
        });

        Schema::table('product_translations', function (Blueprint $table): void {
            $table->char('lang_code', 2)->change();
        });

        Schema::table('promotion_translations', function (Blueprint $table): void {
            $table->char('lang_code', 2)->change();
        });
    }
};
