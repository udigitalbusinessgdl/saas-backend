<?php

namespace Tests\Feature\Api\Public;

use App\Enums\ContentStatus;
use App\Enums\OrderStatus;
use App\Models\Location;
use App\Models\Product;
use App\Models\TenantPaymentCredential;
use App\Services\Payment\StripeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Stripe\PaymentIntent;
use Tests\TestCase;

class OrderCreationTest extends TestCase
{
    use RefreshDatabase;

    private function publishedProduct(float $price = 250.0): Product
    {
        $product = Product::factory()->withTranslation('Pastel chocolate')->published()->create([
            'price' => $price,
        ]);
        return $product;
    }

    private function publishedLocation(): Location
    {
        return Location::factory()->create();
    }

    private function mockStripe(): void
    {
        // PaymentIntent real (no mock), construido directamente — Stripe permite
        // crear instancias con un id y setear propiedades vía constructor.
        $intent = new PaymentIntent('pi_test_'.uniqid());
        $intent->client_secret = 'pi_test_secret_'.uniqid();

        $mock = Mockery::mock(StripeService::class);
        $mock->shouldReceive('createPaymentIntent')->andReturn($intent);
        $this->app->instance(StripeService::class, $mock);
    }

    public function test_public_can_create_order(): void
    {
        $this->setupTenant();
        $product = $this->publishedProduct();
        $location = $this->publishedLocation();
        $this->mockStripe();

        // Stripe creds for the tenant (no aplica realmente porque mockeamos service,
        // pero agrega defensa de regresión si se quita el mock).
        TenantPaymentCredential::create([
            'provider' => 'stripe', 'enabled' => true,
            'publishable_key' => 'pk_test_x', 'secret_key' => 'sk_test_x',
        ]);

        $payload = [
            'customer_email' => 'cliente@example.com',
            'customer_name'  => 'Juan Pérez',
            'customer_phone' => '5551234567',
            'location_id'    => $location->id,
            'pickup_at'      => now()->addDay()->setTime(10, 30, 0)->toIso8601String(),
            'notes'          => 'Sin chocolate por favor',
            'items'          => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ];

        $this->withTenantHeader()
             ->postJson(route('api.v1.orders.store'), $payload)
             ->assertCreated()
             ->assertJsonStructure(['data' => ['order_number', 'total_cents', 'currency', 'client_secret']]);

        $this->assertDatabaseHas('orders', [
            'customer_email' => 'cliente@example.com',
            'status'         => OrderStatus::PendingPayment->value,
            'total_cents'    => 50000,   // 250 * 2 * 100
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_id'            => $product->id,
            'product_name_snapshot' => 'Pastel chocolate',
            'quantity'              => 2,
        ]);
    }

    public function test_rejects_missing_required_fields(): void
    {
        $this->setupTenant();

        $this->withTenantHeader()
             ->postJson(route('api.v1.orders.store'), [])
             ->assertStatus(422)
             ->assertJsonValidationErrors(['customer_email', 'customer_name', 'customer_phone', 'location_id', 'pickup_at', 'items']);
    }

    public function test_rejects_pickup_at_not_on_30min_slot(): void
    {
        $this->setupTenant();
        $product = $this->publishedProduct();
        $location = $this->publishedLocation();

        $this->withTenantHeader()
             ->postJson(route('api.v1.orders.store'), [
                 'customer_email' => 'a@b.com',
                 'customer_name'  => 'Test',
                 'customer_phone' => '5551234567',
                 'location_id'    => $location->id,
                 'pickup_at'      => now()->addDay()->setTime(10, 17, 0)->toIso8601String(),
                 'items'          => [['product_id' => $product->id, 'quantity' => 1]],
             ])
             ->assertStatus(422)
             ->assertJsonValidationErrors(['pickup_at']);
    }

    public function test_calculates_totals_with_snapshot(): void
    {
        $this->setupTenant();
        $product = $this->publishedProduct(150.50);
        $location = $this->publishedLocation();
        $this->mockStripe();

        $this->withTenantHeader()
             ->postJson(route('api.v1.orders.store'), [
                 'customer_email' => 'a@b.com',
                 'customer_name'  => 'Test',
                 'customer_phone' => '5551234567',
                 'location_id'    => $location->id,
                 'pickup_at'      => now()->addDay()->setTime(11, 0, 0)->toIso8601String(),
                 'items'          => [['product_id' => $product->id, 'quantity' => 3]],
             ])
             ->assertCreated();

        $order = \App\Models\Order::latest('id')->first();
        $this->assertEquals(45150, $order->total_cents);   // 150.50 * 3 * 100
        $this->assertEquals('Pastel chocolate', $order->items->first()->product_name_snapshot);
    }
}
