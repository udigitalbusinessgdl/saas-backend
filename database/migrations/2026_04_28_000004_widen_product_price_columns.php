<?php

/**
 * Amplía las columnas de precio: `decimal(10,2)` (max ≈99M) → `decimal(14,2)`
 * (max ≈999.999G).
 *
 * Motivo: el seeder de Hernández Hernández (inmobiliaria) trae listings
 * cuyo precio en MXN excede 99M (el más alto observado: 189M). Con (10,2)
 * MySQL rechaza el insert con SQLSTATE 22003. Ampliar a (14,2) cubre
 * inmuebles, terrenos comerciales y catálogos de bienes raíces sin tocar
 * el resto del sistema.
 *
 * Usamos `DB::statement` para evitar conflictos con el `ENUM('status')` de
 * `products` que Laravel reescribiría con `->change()` en algunas versiones.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE `products` MODIFY COLUMN `price` DECIMAL(14, 2) NULL');
        DB::statement('ALTER TABLE `product_prices` MODIFY COLUMN `price_amount` DECIMAL(14, 2) NOT NULL');

        if (Schema::hasColumn('product_prices', 'cost_amount')) {
            DB::statement('ALTER TABLE `product_prices` MODIFY COLUMN `cost_amount` DECIMAL(14, 2) NULL');
        }
    }

    public function down(): void
    {
        // Solo revertir si los datos caben — si hubo precios > 99M, este down
        // truncaría. Aceptable porque la migración up es trivialmente
        // reversible mientras nadie haya guardado precios fuera del rango anterior.
        DB::statement('ALTER TABLE `products` MODIFY COLUMN `price` DECIMAL(10, 2) NULL');
        DB::statement('ALTER TABLE `product_prices` MODIFY COLUMN `price_amount` DECIMAL(10, 2) NOT NULL');

        if (Schema::hasColumn('product_prices', 'cost_amount')) {
            DB::statement('ALTER TABLE `product_prices` MODIFY COLUMN `cost_amount` DECIMAL(10, 2) NULL');
        }
    }
};
