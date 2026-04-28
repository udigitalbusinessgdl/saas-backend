<?php

namespace Database\Factories;

use App\Enums\LeadStatus;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Lead> */
class LeadFactory extends Factory
{
    protected $model = Lead::class;

    public function definition(): array
    {
        return [
            // tenant_id se setea por el caller (no hay tenant default).
            'product_id'   => null,
            'name'         => fake()->name(),
            'email'        => fake()->unique()->safeEmail(),
            'phone'        => fake()->numerify('55########'),
            'message'      => fake()->optional()->sentence(),
            'status'       => LeadStatus::New_,
            'contacted_at' => null,
            'contacted_by' => null,
            'meta'         => null,
        ];
    }

    public function contacted(): static
    {
        return $this->state([
            'status'       => LeadStatus::Contacted,
            'contacted_at' => now(),
        ]);
    }
}
