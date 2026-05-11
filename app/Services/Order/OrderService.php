<?php

namespace App\Services\Order;

use App\Enums\ContentStatus;
use App\Enums\OrderStatus;
use App\Mail\OrderConfirmationMail;
use App\Mail\OrderReadyForPickupMail;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Mail\TenantMailer;
use App\Services\Payment\StripeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class OrderService
{
    public function __construct(
        private readonly OrderNumberGenerator $numberGenerator,
        private readonly PickupCodeGenerator $pickupGenerator,
        private readonly StripeService $stripe,
        private readonly TenantMailer $mailer,
    ) {}

    /**
     * Crea orden en pending_payment + PaymentIntent en Stripe.
     * Retorna [order, client_secret] para que el frontend confirme.
     *
     * @param array $payload validado por StoreOrderRequest
     * @return array{order: Order, client_secret: string}
     */
    public function createPendingOrder(Tenant $tenant, array $payload): array
    {
        $location = Location::where('id', $payload['location_id'])
            ->where('status', ContentStatus::Published)
            ->firstOrFail();

        $items = $this->resolveItems($payload['items']);

        // Recalculo total server-side (no confiar en el cliente).
        $subtotalCents = 0;
        foreach ($items as $i) {
            $subtotalCents += $i['unit_price_cents'] * $i['quantity'];
        }

        // IVA ya incluido en precio (decisión MVP). tax_cents = 16/116 del total.
        // Esto da reportes correctos sin alterar el precio mostrado al cliente.
        $taxCents = (int) round($subtotalCents * 16 / 116);
        $totalCents = $subtotalCents;

        $order = DB::transaction(function () use ($tenant, $payload, $location, $items, $subtotalCents, $taxCents, $totalCents): Order {
            $order = Order::create([
                'order_number'   => $this->numberGenerator->generate($tenant),
                'customer_email' => $payload['customer_email'],
                'customer_name'  => $payload['customer_name'],
                'customer_phone' => $payload['customer_phone'],
                'location_id'    => $location->id,
                'pickup_at'      => $payload['pickup_at'],
                'status'         => OrderStatus::PendingPayment,
                'subtotal_cents' => $subtotalCents,
                'tax_cents'      => $taxCents,
                'total_cents'    => $totalCents,
                'currency'       => 'MXN',
                'notes'          => $payload['notes'] ?? null,
            ]);

            foreach ($items as $i) {
                $order->items()->create([
                    'product_id'            => $i['product_id'],
                    'product_name_snapshot' => $i['name'],
                    'product_slug_snapshot' => $i['slug'],
                    'unit_price_cents'      => $i['unit_price_cents'],
                    'quantity'              => $i['quantity'],
                    'line_total_cents'      => $i['unit_price_cents'] * $i['quantity'],
                ]);
            }

            $this->logTransition($order, null, OrderStatus::PendingPayment, null, 'Orden creada');

            return $order;
        });

        // PaymentIntent fuera de transaction (network call).
        $intent = $this->stripe->createPaymentIntent($tenant, $order);
        $order->update(['payment_intent_id' => $intent->id]);

        return ['order' => $order->fresh('items'), 'client_secret' => $intent->client_secret];
    }

    /**
     * Llamado desde StripeWebhookProcessor cuando el pago se confirma.
     * Genera pickup_code, marca paid, envía email.
     */
    public function markPaid(Order $order): void
    {
        if ($order->status !== OrderStatus::PendingPayment) {
            // Idempotencia: si ya está paid o más allá, ignoramos.
            return;
        }

        DB::transaction(function () use ($order): void {
            $tenant = $order->tenant;
            $code = $this->pickupGenerator->generate($tenant);

            $order->update([
                'pickup_code' => $code,
                'status'      => OrderStatus::Paid,
                'paid_at'     => now(),
            ]);

            $this->logTransition($order, OrderStatus::PendingPayment, OrderStatus::Paid, null, 'Pago confirmado por Stripe');
        });

        $this->safeSend($order, fn () => $this->mailer->send(
            $order->tenant,
            $order->customer_email,
            (new OrderConfirmationMail($order->fresh('items.product', 'location')))
                ->locale($this->emailLocale($order))
        ));
    }

    public function markPaymentFailed(Order $order, ?string $reason = null): void
    {
        if ($order->status !== OrderStatus::PendingPayment) {
            return;
        }

        $order->update(['status' => OrderStatus::PaymentFailed]);
        $this->logTransition($order, OrderStatus::PendingPayment, OrderStatus::PaymentFailed, null, $reason);
    }

    /**
     * Transición desde admin. Valida que sea permitida según
     * OrderStatus::allowedTransitionsFromAdmin().
     */
    public function transition(Order $order, OrderStatus $to, ?User $user, ?string $reason = null): void
    {
        $allowed = $order->status->allowedTransitionsFromAdmin();
        if (! in_array($to, $allowed, true)) {
            throw new InvalidArgumentException(
                "Transición no permitida: {$order->status->value} → {$to->value}"
            );
        }

        DB::transaction(function () use ($order, $to, $user, $reason): void {
            $from = $order->status;
            $order->update(['status' => $to, 'updated_by' => $user?->id]);
            $this->logTransition($order, $from, $to, $user, $reason);

            AuditService::log($order, 'transitioned', $user, ['status' => $from->value], ['status' => $to->value]);
        });

        // Side effects
        if ($to === OrderStatus::ReadyForPickup) {
            $this->safeSend($order, fn () => $this->mailer->send(
                $order->tenant,
                $order->customer_email,
                (new OrderReadyForPickupMail($order->fresh('items.product', 'location')))
                    ->locale($this->emailLocale($order))
            ));
        }
    }

    /**
     * Locale para el email transaccional al cliente final.
     * Prioridad: customer_locale del order > default_locale del tenant > 'es'.
     */
    private function emailLocale(Order $order): string
    {
        return $order->customer_locale
            ?: $order->tenant->default_locale
            ?: 'es';
    }

    /**
     * Refund completo desde admin. Razón obligatoria. NO toca Stripe (decisión
     * MVP: refunds en Stripe se hacen manualmente fuera del sistema, ver ADR
     * 0009). Solo cambia estado a refunded.
     */
    public function markRefunded(Order $order, User $user, string $reason): void
    {
        if ($order->status === OrderStatus::Refunded) {
            return;
        }

        $from = $order->status;
        $order->update([
            'status'        => OrderStatus::Refunded,
            'refunded_at'   => now(),
            'refund_reason' => $reason,
            'updated_by'    => $user->id,
        ]);

        $this->logTransition($order, $from, OrderStatus::Refunded, $user, $reason);
        AuditService::log($order, 'refunded', $user, ['status' => $from->value], ['status' => OrderStatus::Refunded->value, 'reason' => $reason]);
    }

    private function resolveItems(array $rawItems): array
    {
        $productIds = array_column($rawItems, 'product_id');
        $products = Product::where('status', ContentStatus::Published)
            ->whereIn('id', $productIds)
            ->with('esTranslation')
            ->get()
            ->keyBy('id');

        $resolved = [];
        foreach ($rawItems as $item) {
            $product = $products->get($item['product_id']);
            if (! $product) {
                throw new InvalidArgumentException(
                    "Producto {$item['product_id']} no disponible o no pertenece a este tenant."
                );
            }

            // products.price es decimal en DB. Convertimos a centavos integer.
            $unitPriceCents = (int) round(((float) $product->price) * 100);
            if ($unitPriceCents <= 0) {
                throw new InvalidArgumentException(
                    "Producto {$product->id} sin precio definido."
                );
            }

            $resolved[] = [
                'product_id'       => $product->id,
                'name'             => $product->esTranslation?->name ?? $product->slug,
                'slug'             => $product->slug,
                'unit_price_cents' => $unitPriceCents,
                'quantity'         => (int) $item['quantity'],
            ];
        }

        return $resolved;
    }

    private function logTransition(Order $order, ?OrderStatus $from, OrderStatus $to, ?User $user, ?string $reason): void
    {
        OrderStatusHistory::create([
            'order_id'    => $order->id,
            'from_status' => $from,
            'to_status'   => $to,
            'user_id'     => $user?->id,
            'reason'      => $reason,
            'created_at'  => now(),
        ]);
    }

    /** Envía email sin reventar el flujo si SMTP del tenant falla. */
    private function safeSend(Order $order, \Closure $send): void
    {
        try {
            $send();
        } catch (\Throwable $e) {
            Log::warning('Order email failed', [
                'order_id' => $order->id,
                'tenant'   => $order->tenant_id,
                'error'    => $e->getMessage(),
            ]);
        }
    }
}
