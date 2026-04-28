<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Models\TenantPaymentCredential;
use Illuminate\Http\JsonResponse;

class CheckoutConfigController extends Controller
{
    /**
     * Devuelve los datos públicos que el frontend necesita para inicializar
     * Stripe Elements (publishable_key, currency).
     *
     * No expone secret_key ni webhook_secret. Si el tenant no tiene Stripe
     * habilitado, responde 503 con mensaje accionable para que el frontend
     * muestre estado "pagos no disponibles" sin reventar.
     */
    public function show(): JsonResponse
    {
        $creds = TenantPaymentCredential::where('provider', 'stripe')->first();

        if (! $creds || ! $creds->enabled || ! $creds->publishable_key) {
            return response()->json([
                'message' => 'El método de pago no está disponible para este establecimiento en este momento.',
            ], 503);
        }

        return response()->json([
            'data' => [
                'publishable_key' => $creds->publishable_key,
                'currency'        => 'MXN',
            ],
        ]);
    }
}
