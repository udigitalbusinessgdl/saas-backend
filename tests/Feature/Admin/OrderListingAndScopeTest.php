<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Models\Location;
use App\Models\Order;
use App\Models\TenantUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderListingAndScopeTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsTenant(User $user): self
    {
        return $this->session(['tenant_id' => $this->tenant->id])->actingAs($user);
    }

    /**
     * Crea un location_admin del tenant activo asignado a la location dada.
     */
    private function locationAdminFor(Location $location): User
    {
        $user = User::factory()->create();
        TenantUser::create([
            'tenant_id'   => $this->tenant->id,
            'user_id'     => $user->id,
            'role'        => 'location_admin',
            'location_id' => $location->id,
        ]);

        return $user;
    }

    public function test_default_filter_shows_only_active_statuses(): void
    {
        $admin = $this->tenantUser('admin');

        Order::factory()->paid()->create(['order_number' => 'PA-2026-000100']);
        Order::factory()->state(['status' => OrderStatus::Preparing])->create(['order_number' => 'PA-2026-000101']);
        Order::factory()->state(['status' => OrderStatus::ReadyForPickup])->create(['order_number' => 'PA-2026-000102']);
        Order::factory()->state(['status' => OrderStatus::PickedUp])->create(['order_number' => 'PA-2026-000103']);
        Order::factory()->create(['order_number' => 'PA-2026-000104']); // pending_payment
        Order::factory()->state(['status' => OrderStatus::Cancelled])->create(['order_number' => 'PA-2026-000105']);

        $this->actingAsTenant($admin)
             ->get(route('admin.orders.index'))
             ->assertOk()
             ->assertSee('PA-2026-000100')
             ->assertSee('PA-2026-000101')
             ->assertSee('PA-2026-000102')
             ->assertDontSee('PA-2026-000103')
             ->assertDontSee('PA-2026-000104')
             ->assertDontSee('PA-2026-000105');
    }

    public function test_status_all_shows_every_order(): void
    {
        $admin = $this->tenantUser('admin');

        Order::factory()->paid()->create(['order_number' => 'PA-2026-000200']);
        Order::factory()->state(['status' => OrderStatus::PickedUp])->create(['order_number' => 'PA-2026-000201']);
        Order::factory()->create(['order_number' => 'PA-2026-000202']); // pending_payment

        $this->actingAsTenant($admin)
             ->get(route('admin.orders.index', ['status' => 'all']))
             ->assertOk()
             ->assertSee('PA-2026-000200')
             ->assertSee('PA-2026-000201')
             ->assertSee('PA-2026-000202');
    }

    public function test_specific_status_filter_shows_only_that_status(): void
    {
        $admin = $this->tenantUser('admin');

        Order::factory()->paid()->create(['order_number' => 'PA-2026-000300']);
        Order::factory()->state(['status' => OrderStatus::PickedUp])->create(['order_number' => 'PA-2026-000301']);

        $this->actingAsTenant($admin)
             ->get(route('admin.orders.index', ['status' => 'picked_up']))
             ->assertOk()
             ->assertSee('PA-2026-000301')
             ->assertDontSee('PA-2026-000300');
    }

    public function test_location_admin_only_sees_orders_from_their_location(): void
    {
        $this->setupTenant();
        $locA = Location::factory()->create();
        $locB = Location::factory()->create();

        Order::factory()->paid()->create(['location_id' => $locA->id, 'order_number' => 'PA-2026-000400']);
        Order::factory()->paid()->create(['location_id' => $locB->id, 'order_number' => 'PA-2026-000401']);

        $user = $this->locationAdminFor($locA);

        $this->actingAsTenant($user)
             ->get(route('admin.orders.index'))
             ->assertOk()
             ->assertSee('PA-2026-000400')
             ->assertDontSee('PA-2026-000401');
    }

    public function test_location_admin_query_param_cannot_override_location_scope(): void
    {
        $this->setupTenant();
        $locA = Location::factory()->create();
        $locB = Location::factory()->create();

        Order::factory()->paid()->create(['location_id' => $locA->id, 'order_number' => 'PA-2026-000500']);
        Order::factory()->paid()->create(['location_id' => $locB->id, 'order_number' => 'PA-2026-000501']);

        $user = $this->locationAdminFor($locA);

        // Aunque pase ?location_id=B, debe seguir viendo solo A.
        $this->actingAsTenant($user)
             ->get(route('admin.orders.index', ['location_id' => $locB->id]))
             ->assertOk()
             ->assertSee('PA-2026-000500')
             ->assertDontSee('PA-2026-000501');
    }

    public function test_location_admin_cannot_view_order_from_other_location(): void
    {
        $this->setupTenant();
        $locA = Location::factory()->create();
        $locB = Location::factory()->create();

        $orderB = Order::factory()->paid()->create(['location_id' => $locB->id]);

        $user = $this->locationAdminFor($locA);

        $this->actingAsTenant($user)
             ->get(route('admin.orders.show', $orderB))
             ->assertForbidden();
    }

    public function test_location_admin_can_transition_their_own_location_order(): void
    {
        $this->setupTenant();
        $loc = Location::factory()->create();
        $order = Order::factory()->paid()->create(['location_id' => $loc->id]);

        $user = $this->locationAdminFor($loc);

        $this->actingAsTenant($user)
             ->post(route('admin.orders.transition', $order), ['to' => 'preparing'])
             ->assertRedirect();

        $this->assertEquals(OrderStatus::Preparing, $order->fresh()->status);
    }

    public function test_location_admin_cannot_transition_other_location_order(): void
    {
        $this->setupTenant();
        $locA = Location::factory()->create();
        $locB = Location::factory()->create();
        $orderB = Order::factory()->paid()->create(['location_id' => $locB->id]);

        $user = $this->locationAdminFor($locA);

        $this->actingAsTenant($user)
             ->post(route('admin.orders.transition', $orderB), ['to' => 'preparing'])
             ->assertForbidden();

        $this->assertEquals(OrderStatus::Paid, $orderB->fresh()->status);
    }

    public function test_location_admin_cannot_refund(): void
    {
        $this->setupTenant();
        $loc = Location::factory()->create();
        $order = Order::factory()->state(['status' => OrderStatus::Cancelled, 'location_id' => $loc->id])->create();

        $user = $this->locationAdminFor($loc);

        $this->actingAsTenant($user)
             ->post(route('admin.orders.refund', $order), ['reason' => 'razon de prueba con suficiente longitud'])
             ->assertForbidden();

        $this->assertEquals(OrderStatus::Cancelled, $order->fresh()->status);
    }
}
