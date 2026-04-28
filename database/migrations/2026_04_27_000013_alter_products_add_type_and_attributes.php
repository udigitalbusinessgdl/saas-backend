<?php

/**
 * Agrega `product_type_id` (FK) y `attributes` (JSON) a products.
 *
 * `product_type_id` es nullable porque al momento de aplicar la migración
 * los productos existentes aún no tienen tipo asignado. La migración de
 * datos posterior (000014) los backfilla con el tipo "cake" creado para
 * el tenant Pastelería América.
 *
 * `attributes` JSON: valores específicos del tipo. Schema lo dicta el tipo
 * (`product_types.attributes_schema`). Validación dinámica en
 * StoreProductRequest / UpdateProductRequest.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->foreignId('product_type_id')
                  ->nullable()
                  ->after('product_category_id')
                  ->constrained('product_types')
                  ->nullOnDelete();
            $table->json('attributes')->nullable()->after('image_path');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropForeign(['product_type_id']);
            $table->dropColumn(['product_type_id', 'attributes']);
        });
    }
};
