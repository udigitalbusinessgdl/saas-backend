<?php

namespace Database\Factories;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Appointment> */
class AppointmentFactory extends Factory
{
    protected $model = Appointment::class;

    public function definition(): array
    {
        return [
            'name'         => fake()->name(),
            'email'        => fake()->unique()->safeEmail(),
            'phone'        => fake()->numerify('55########'),
            'topic'        => fake()->optional()->sentence(),
            'requested_at' => now()->addDays(fake()->numberBetween(1, 14))->setTime(fake()->numberBetween(9, 18), 0),
            'status'       => AppointmentStatus::Pending,
        ];
    }

    public function completed(): static
    {
        return $this->state([
            'status'     => AppointmentStatus::Completed,
            'decided_at' => now(),
        ]);
    }
}
