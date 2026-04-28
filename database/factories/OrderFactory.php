<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Location;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'order_number'   => 'PA-2026-'.str_pad((string) fake()->unique()->numberBetween(1, 999999), 6, '0', STR_PAD_LEFT),
            'customer_email' => fake()->safeEmail(),
            'customer_name'  => fake()->name(),
            'customer_phone' => fake()->numerify('55########'),
            'location_id'    => Location::factory(),
            'pickup_at'      => now()->addDay()->setTime(10, 30, 0),
            'status'         => OrderStatus::PendingPayment,
            'subtotal_cents' => 25000,
            'tax_cents'      => 3448,
            'total_cents'    => 25000,
            'currency'       => 'MXN',
        ];
    }

    public function paid(): static
    {
        return $this->state([
            'status'      => OrderStatus::Paid,
            'paid_at'     => now(),
            'pickup_code' => 'PA-TEST'.fake()->numerify('##'),
        ]);
    }
}
