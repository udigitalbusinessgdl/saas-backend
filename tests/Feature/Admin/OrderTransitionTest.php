<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTransitionTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsTenant(User $user): self
    {
        return $this->session(['tenant_id' => $this->tenant->id])->actingAs($user);
    }

    public function test_admin_can_transition_paid_to_preparing(): void
    {
        $admin = $this->tenantUser('admin');
        $order = Order::factory()->paid()->create();

        $this->actingAsTenant($admin)
             ->post(route('admin.orders.transition', $order), ['to' => 'preparing'])
             ->assertRedirect();

        $this->assertEquals(OrderStatus::Preparing, $order->fresh()->status);
        $this->assertDatabaseHas('order_status_history', [
            'order_id'    => $order->id,
            'from_status' => 'paid',
            'to_status'   => 'preparing',
            'user_id'     => $admin->id,
        ]);
    }

    public function test_editor_cannot_transition_orders(): void
    {
        $editor = $this->tenantUser('editor');
        $order = Order::factory()->paid()->create();

        $this->actingAsTenant($editor)
             ->post(route('admin.orders.transition', $order), ['to' => 'preparing'])
             ->assertForbidden();

        $this->assertEquals(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_cannot_skip_states(): void
    {
        $admin = $this->tenantUser('admin');
        $order = Order::factory()->paid()->create();

        // paid → ready_for_pickup no permitido (debe pasar por preparing).
        $this->actingAsTenant($admin)
             ->post(route('admin.orders.transition', $order), ['to' => 'ready_for_pickup'])
             ->assertRedirect();

        // El estado no cambió (el service throw, controller redirige con error).
        $this->assertEquals(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_orders_isolated_per_tenant(): void
    {
        $tenantA = $this->setupTenant();
        $userA   = $this->tenantUser('admin', $tenantA);
        Order::factory()->paid()->create();

        $tenantB = Tenant::factory()->create(['slug' => 'tenant-b-orders']);
        $userB   = $this->tenantUser('admin', $tenantB);
        $this->bindTenant($tenantB);

        $this->session(['tenant_id' => $tenantB->id])
             ->actingAs($userB)
             ->get(route('admin.orders.index'))
             ->assertOk()
             ->assertSee('No hay pedidos.');
    }
}
