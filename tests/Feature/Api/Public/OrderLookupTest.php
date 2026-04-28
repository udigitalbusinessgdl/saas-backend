<?php

namespace Tests\Feature\Api\Public;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_order_by_payment_intent_id(): void
    {
        $this->setupTenant();
        $order = Order::factory()->paid()->create([
            'payment_intent_id' => 'pi_test_lookup_123',
        ]);

        $this->withTenantHeader()
             ->getJson(route('api.v1.orders.lookup', ['pi' => 'pi_test_lookup_123']))
             ->assertOk()
             ->assertJsonPath('data.order_number', $order->order_number)
             ->assertJsonPath('data.pickup_code', $order->pickup_code)
             ->assertJsonPath('data.status', OrderStatus::Paid->value);
    }

    public function test_returns_pending_order_without_pickup_code(): void
    {
        $this->setupTenant();
        $order = Order::factory()->create([
            'payment_intent_id' => 'pi_test_pending_456',
            'status'            => OrderStatus::PendingPayment,
        ]);

        $this->withTenantHeader()
             ->getJson(route('api.v1.orders.lookup', ['pi' => 'pi_test_pending_456']))
             ->assertOk()
             ->assertJsonPath('data.status', OrderStatus::PendingPayment->value)
             ->assertJsonPath('data.pickup_code', null);
    }

    public function test_returns_404_for_unknown_payment_intent(): void
    {
        $this->setupTenant();

        $this->withTenantHeader()
             ->getJson(route('api.v1.orders.lookup', ['pi' => 'pi_test_does_not_exist']))
             ->assertStatus(404);
    }

    public function test_does_not_leak_orders_across_tenants(): void
    {
        // Tenant A
        $tenantA = $this->setupTenant();
        Order::factory()->paid()->create([
            'payment_intent_id' => 'pi_cross_tenant_test',
        ]);

        // Tenant B
        $tenantB = \App\Models\Tenant::factory()->create(['slug' => 'tenant-b-lookup']);
        $this->bindTenant($tenantB);

        $this->withTenantHeader($tenantB)
             ->getJson(route('api.v1.orders.lookup', ['pi' => 'pi_cross_tenant_test']))
             ->assertStatus(404);
    }
}
