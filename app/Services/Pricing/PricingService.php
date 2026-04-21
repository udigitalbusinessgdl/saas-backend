<?php

namespace App\Services\Pricing;

use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PricingService
{
    /**
     * Establece el precio actual del producto de forma atómica.
     *
     * - Bloquea la fila del producto para serializar escrituras concurrentes.
     * - Marca todos los precios anteriores como is_current = false.
     * - Inserta el nuevo precio con is_current = true.
     * - Sincroniza products.price como caché desnormalizada.
     *
     * Campos renombrados en migración 013:
     *   amount  → price_amount
     *   set_by  → created_by
     */
    public function setCurrent(Product $product, array $data): ProductPrice
    {
        return DB::transaction(function () use ($product, $data): ProductPrice {
            // Lock de escritura: serializa cualquier transacción concurrente
            // que intente modificar precios del mismo producto
            Product::lockForUpdate()->findOrFail($product->id);

            // Desactivar todos los precios actuales del producto
            $product->prices()
                    ->where('is_current', true)
                    ->update(['is_current' => false]);

            // Insertar nuevo precio actual
            $price = $product->prices()->create([
                'price_amount'  => $data['price_amount'],
                'cost_amount'   => $data['cost_amount'] ?? null,
                'currency_code' => $data['currency_code'] ?? 'MXN',
                'is_current'    => true,
                'notes'         => $data['notes'] ?? null,
                'created_by'    => $data['created_by'] ?? null,
            ]);

            // Sincronizar caché en products.price para consultas rápidas
            $product->update(['price' => $data['price_amount']]);

            return $price;
        });
    }

    /**
     * Devuelve el precio marcado como current, o null si el producto no tiene precios.
     */
    public function getCurrent(Product $product): ?ProductPrice
    {
        return $product->prices()
                       ->where('is_current', true)
                       ->latest()
                       ->first();
    }

    /**
     * Historial completo de precios del producto, más reciente primero.
     */
    public function getHistory(Product $product): Collection
    {
        return $product->prices()
                       ->with('createdByUser')
                       ->orderByDesc('created_at')
                       ->orderByDesc('id')
                       ->get();
    }
}
