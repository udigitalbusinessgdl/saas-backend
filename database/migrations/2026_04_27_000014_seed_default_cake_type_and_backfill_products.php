<?php

/**
 * Migración de DATOS:
 *
 *   1. Crea el tipo "cake" si no existe (idempotente).
 *   2. Asigna el tipo "cake" a TODOS los tenants existentes vía la pivot
 *      tenant_product_types.
 *   3. Backfilla products.product_type_id = id del tipo cake.
 *   4. Mueve `product_translations.ingredients` (es) → `products.attributes->ingredients`.
 *
 * Después de esta migración, la columna `product_translations.ingredients`
 * queda vacía y es candidata a borrarse — eso lo hace la migración 000015
 * por separado para mantener una sola responsabilidad por archivo.
 *
 * Idempotente: si ya hay un tipo "cake", no se crea de nuevo. Si ya hay
 * productos con product_type_id, no se sobreescriben.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Crear tipo "cake" si no existe.
        $cakeTypeId = DB::table('product_types')->where('slug', 'cake')->value('id');

        if (! $cakeTypeId) {
            $cakeTypeId = DB::table('product_types')->insertGetId([
                'slug'              => 'cake',
                'label'             => 'Pastel',
                'singular_label'    => 'pastel',
                'plural_label'      => 'pasteles',
                'description'       => 'Pasteles y productos de pastelería. Tipo inicial creado durante la migración a tipos configurables.',
                'attributes_schema' => json_encode([
                    [
                        'key'      => 'ingredients',
                        'label'    => 'Ingredientes',
                        'type'     => 'text',
                        'required' => false,
                        'help'     => 'Texto libre con los ingredientes principales.',
                        'group'    => 'composición',
                    ],
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 2. Asignar el tipo cake a todos los tenants existentes (idempotente).
        $tenantIds = DB::table('tenants')->pluck('id');
        foreach ($tenantIds as $tenantId) {
            $exists = DB::table('tenant_product_types')
                ->where('tenant_id', $tenantId)
                ->where('product_type_id', $cakeTypeId)
                ->exists();

            if (! $exists) {
                DB::table('tenant_product_types')->insert([
                    'tenant_id'       => $tenantId,
                    'product_type_id' => $cakeTypeId,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
            }
        }

        // 3. Backfill product_type_id = cake en productos sin tipo.
        DB::table('products')
            ->whereNull('product_type_id')
            ->update(['product_type_id' => $cakeTypeId]);

        // 4. Mover ingredients (es) → attributes->ingredients.
        // Solo afecta productos que tengan ingredientes no-vacíos en la
        // traducción es y que aún no tengan attributes seteado.
        $rows = DB::table('product_translations')
            ->where('lang_code', 'es')
            ->whereNotNull('ingredients')
            ->where('ingredients', '!=', '')
            ->select('product_id', 'ingredients')
            ->get();

        foreach ($rows as $row) {
            $current = DB::table('products')->where('id', $row->product_id)->value('attributes');
            $attrs   = $current ? json_decode($current, true) : [];

            // No sobreescribir si ya hay un ingredients en attributes.
            if (! isset($attrs['ingredients']) || $attrs['ingredients'] === null || $attrs['ingredients'] === '') {
                $attrs['ingredients'] = $row->ingredients;
                DB::table('products')
                    ->where('id', $row->product_id)
                    ->update(['attributes' => json_encode($attrs)]);
            }
        }
    }

    public function down(): void
    {
        // Migración de datos no se revierte automáticamente. Si se hace
        // rollback, la columna `attributes` queda con datos huérfanos pero
        // el siguiente migrate up es idempotente.
    }
};
