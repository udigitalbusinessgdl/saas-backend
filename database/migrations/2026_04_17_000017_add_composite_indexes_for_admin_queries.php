<?php

/**
 * Índices compuestos optimizados para queries frecuentes del admin y API pública.
 *
 * products(status, deleted_at, sort_order, product_category_id)
 *   → Listado público: WHERE status='published' AND deleted_at IS NULL ORDER BY sort_order
 *
 * promotions(status, deleted_at, priority, start_at, end_at)
 *   → Carrusel público: WHERE status='published' AND deleted_at IS NULL
 *     AND (start_at IS NULL OR start_at<=NOW()) AND (end_at IS NULL OR end_at>=NOW())
 *     ORDER BY priority DESC
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->index(
                ['tenant_id', 'status', 'deleted_at', 'sort_order', 'product_category_id'],
                'products_public_listing_idx',
            );
        });

        Schema::table('promotions', function (Blueprint $table): void {
            $table->index(
                ['tenant_id', 'status', 'deleted_at', 'priority', 'start_at', 'end_at'],
                'promotions_carousel_idx',
            );
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex('products_public_listing_idx');
        });

        Schema::table('promotions', function (Blueprint $table): void {
            $table->dropIndex('promotions_carousel_idx');
        });
    }
};
