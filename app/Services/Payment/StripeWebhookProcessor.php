<?php

namespace App\Services\Payment;

use App\Models\Order;
use App\Models\ProcessedWebhookEvent;
use App\Models\Tenant;
use App\Models\TenantPaymentCredential;
use App\Services\Order\OrderService;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Stripe\Event;
use Stripe\Webhook;
use UnexpectedValueException;
use Stripe\Exception\SignatureVerificationException;

/**
 * Procesa webhooks de Stripe con verificación de firma e idempotencia.
 *
 * Flujo:
 *   1. Recibimos POST en /webhooks/stripe/{tenant_slug}.
 *   2. Buscamos las creds del tenant (signing secret).
 *   3. Verificamos firma. Si falla → 400.
 *   4. Verificamos idempotencia: insert atómico en processed_webhook_events.
 *      Si ya existe → 200 OK (silencioso, ya procesado).
 *   5. Procesamos según event_type.
 *
 * Eventos manejados (ver ADR 0009):
 *   - payment_intent.succeeded → markPaid
 *   - payment_intent.payment_failed → markPaymentFailed
 */
class StripeWebhookProcessor
{
    public function __construct(private readonly OrderService $orders) {}

    /**
     * @throws SignatureVerificationException si la firma es inválida
     */
    public function process(Tenant $tenant, string $payload, string $sigHeader): void
    {
        $creds = TenantPaymentCredential::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('provider', 'stripe')
            ->first();

        if (! $creds || ! $creds->webhook_secret) {
            throw new RuntimeException("Tenant {$tenant->slug} sin webhook_secret configurado.");
        }

        // Verificación de firma — si falla, throw que el caller convierte en 400.
        $event = Webhook::constructEvent($payload, $sigHeader, $creds->webhook_secret);

        // Idempotencia: insert + UNIQUE. Si ya existe, salir.
        try {
            ProcessedWebhookEvent::create([
                'tenant_id'    => $tenant->id,
                'provider'     => 'stripe',
                'event_id'     => $event->id,
                'event_type'   => $event->type,
                'processed_at' => now(),
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            // Duplicate key → ya procesado.
            if ($this->isDuplicateKey($e)) {
                Log::info('Stripe webhook skipped (duplicate event)', [
                    'event_id' => $event->id,
                    'tenant'   => $tenant->slug,
                ]);
                return;
            }
            throw $e;
        }

        $this->dispatch($event);
    }

    private function dispatch(Event $event): void
    {
        $intent = $event->data->object ?? null;
        if (! $intent || ! isset($intent->metadata['order_id'])) {
            Log::warning('Stripe webhook missing order_id metadata', ['event_id' => $event->id]);
            return;
        }

        $order = Order::withoutGlobalScopes()->find((int) $intent->metadata['order_id']);
        if (! $order) {
            Log::warning('Stripe webhook for unknown order', [
                'event_id' => $event->id,
                'order_id' => $intent->metadata['order_id'],
            ]);
            return;
        }

        // Bind tenant para que BelongsToTenant funcione en operaciones internas.
        app()->instance('tenant', $order->tenant);

        match ($event->type) {
            'payment_intent.succeeded'      => $this->orders->markPaid($order),
            'payment_intent.payment_failed' => $this->orders->markPaymentFailed(
                $order,
                $intent->last_payment_error->message ?? 'Pago rechazado'
            ),
            default => Log::info('Stripe webhook event ignored', ['type' => $event->type]),
        };
    }

    private function isDuplicateKey(\Illuminate\Database\QueryException $e): bool
    {
        // MySQL 1062, SQLite 19. Ambos detectables por código.
        $code = $e->errorInfo[1] ?? null;
        return $code === 1062 || str_contains($e->getMessage(), 'Duplicate');
    }
}
