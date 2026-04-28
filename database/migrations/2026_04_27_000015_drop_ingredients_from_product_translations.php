<?php

/**
 * Drop `ingredients` de `product_translations`. Quedó vacía después de
 * la migración 000014 que movió los datos a `products.attributes`.
 *
 * Si alguna tenant pidiera ingredients multilingüe a futuro, el campo
 * se vuelve a agregar como atributo del tipo (no como columna fija).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('product_translations', 'ingredients')) {
            Schema::table('product_translations', function (Blueprint $table): void {
                $table->dropColumn('ingredients');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('product_translations', 'ingredients')) {
            Schema::table('product_translations', function (Blueprint $table): void {
                $table->text('ingredients')->nullable()->after('description');
            });
        }
    }
};
