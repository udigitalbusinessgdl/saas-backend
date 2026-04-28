<?php

namespace Tests\Feature\Webhook;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\ProcessedWebhookEvent;
use App\Models\TenantPaymentCredential;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StripeWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const WEBHOOK_SECRET = 'whsec_test_secret_for_unit_tests_only_xxx';

    private function setupCreds(): void
    {
        TenantPaymentCredential::create([
            'provider'        => 'stripe',
            'publishable_key' => 'pk_test_x',
            'secret_key'      => 'sk_test_x',
            'webhook_secret'  => self::WEBHOOK_SECRET,
            'enabled'         => true,
        ]);
    }

    /**
     * Construye payload + signature válida usando el algoritmo de Stripe
     * (HMAC-SHA256 sobre `timestamp.payload`).
     */
    private function signPayload(string $payload, string $secret): array
    {
        $timestamp = time();
        $signedPayload = $timestamp.'.'.$payload;
        $signature = hash_hmac('sha256', $signedPayload, $secret);

        return [
            'payload' => $payload,
            'header'  => "t={$timestamp},v1={$signature}",
        ];
    }

    private function buildEventPayload(string $eventId, string $type, int $orderId): string
    {
        return json_encode([
            'id'      => $eventId,
            'type'    => $type,
            'object'  => 'event',
            'data'    => [
                'object' => [
                    'id'       => 'pi_test_xxx',
                    'object'   => 'payment_intent',
                    'metadata' => [
                        'order_id'    => (string) $orderId,
                        'tenant_slug' => $this->tenant->slug,
                    ],
                ],
            ],
        ]);
    }

    public function test_rejects_invalid_signature(): void
    {
        $this->setupTenant();
        $this->setupCreds();

        $this->withHeaders(['Stripe-Signature' => 't=1,v1=invalidhex'])
             ->postJson("/api/webhooks/stripe/{$this->tenant->slug}", ['fake' => 'payload'])
             ->assertStatus(400);
    }

    public function test_payment_succeeded_marks_order_paid_and_generates_pickup_code(): void
    {
        $this->setupTenant();
        $this->setupCreds();

        $order = Order::factory()->create([
            'status' => OrderStatus::PendingPayment,
        ]);

        $payload = $this->buildEventPayload('evt_unique_'.uniqid(), 'payment_intent.succeeded', $order->id);
        $signed = $this->signPayload($payload, self::WEBHOOK_SECRET);

        $this->call(
            'POST',
            "/api/webhooks/stripe/{$this->tenant->slug}",
            [],
            [],
            [],
            ['HTTP_Stripe-Signature' => $signed['header'], 'CONTENT_TYPE' => 'application/json'],
            $signed['payload']
        )->assertOk();

        $order->refresh();
        $this->assertEquals(OrderStatus::Paid, $order->status);
        $this->assertNotNull($order->pickup_code);
        $this->assertNotNull($order->paid_at);
    }

    public function test_duplicate_event_is_idempotent(): void
    {
        $this->setupTenant();
        $this->setupCreds();

        $order = Order::factory()->create(['status' => OrderStatus::PendingPayment]);
        $eventId = 'evt_dup_'.uniqid();

        $payload = $this->buildEventPayload($eventId, 'payment_intent.succeeded', $order->id);
        $signed = $this->signPayload($payload, self::WEBHOOK_SECRET);

        // Primera vez: procesa.
        $this->call('POST', "/api/webhooks/stripe/{$this->tenant->slug}", [], [], [],
            ['HTTP_Stripe-Signature' => $signed['header'], 'CONTENT_TYPE' => 'application/json'],
            $signed['payload']
        )->assertOk();

        $order->refresh();
        $firstPickupCode = $order->pickup_code;

        // Segunda vez con mismo event_id: no reprocesa, código no cambia.
        $signed2 = $this->signPayload($payload, self::WEBHOOK_SECRET);
        $this->call('POST', "/api/webhooks/stripe/{$this->tenant->slug}", [], [], [],
            ['HTTP_Stripe-Signature' => $signed2['header'], 'CONTENT_TYPE' => 'application/json'],
            $signed2['payload']
        )->assertOk();

        $order->refresh();
        $this->assertEquals($firstPickupCode, $order->pickup_code);
        $this->assertEquals(1, ProcessedWebhookEvent::where('event_id', $eventId)->count());
    }
}
