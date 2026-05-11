<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreOrderRequest;
use App\Models\Order;
use App\Services\Order\OrderService;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $service) {}

    /**
     * Crea pedido + PaymentIntent en Stripe.
     * Frontend usa client_secret para confirmar pago con Stripe Elements.
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        try {
            $result = $this->service->createPendingOrder(tenant(), $request->validated());
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'No se pudo crear el pedido.',
                'error'   => $e->getMessage(),
            ], 422);
        }

        $order = $result['order'];

        return response()->json([
            'data' => [
                'order_number'  => $order->order_number,
                'total_cents'   => $order->total_cents,
                'currency'      => $order->currency,
                'client_secret' => $result['client_secret'],
            ],
        ], 201);
    }

    /**
     * Cliente consulta estado del pedido por pickup_code.
     * No expone payment_intent_id ni info sensible.
     */
    public function show(string $pickupCode): JsonResponse
    {
        $order = Order::where('pickup_code', $pickupCode)
            ->with(['items', 'location.translations'])
            ->first();

        if (! $order) {
            return response()->json(['message' => 'Pedido no encontrado.'], 404);
        }

        return $this->respondWithOrder($order);
    }

    /**
     * Lookup post-pago por payment_intent_id.
     *
     * Stripe redirige al frontend con `?payment_intent=pi_xxx` después de
     * confirmar el pago. El cliente aún NO conoce el pickup_code (lo genera
     * el webhook async), entonces necesita un endpoint para resolver desde
     * el pi_id. El pi_id es un identificador único de Stripe, no enumerable —
     * sirve como token de lookup razonable para info no sensible.
     */
    public function lookup(string $paymentIntentId): JsonResponse
    {
        $order = Order::where('payment_intent_id', $paymentIntentId)
            ->with(['items', 'location.translations'])
            ->first();

        if (! $order) {
            return response()->json(['message' => 'Pedido no encontrado.'], 404);
        }

        return $this->respondWithOrder($order);
    }

    private function respondWithOrder(Order $order): JsonResponse
    {
        return response()->json([
            'data' => [
                'order_number' => $order->order_number,
                'pickup_code'  => $order->pickup_code,
                'status'       => $order->status->value,
                'status_label' => $order->status->label(),
                'pickup_at'    => $order->pickup_at->toIso8601String(),
                'location'     => [
                    'name'    => $order->location?->translation()?->name,
                    'address' => $order->location?->address,
                ],
                'total_cents'  => $order->total_cents,
                'currency'     => $order->currency,
                'items'        => $order->items->map(fn ($it) => [
                    'name'             => $it->product_name_snapshot,
                    'quantity'         => $it->quantity,
                    'unit_price_cents' => $it->unit_price_cents,
                    'line_total_cents' => $it->line_total_cents,
                ])->all(),
            ],
        ]);
    }
}
