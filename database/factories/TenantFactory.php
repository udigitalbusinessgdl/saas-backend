<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'slug'          => Str::slug($name).'-'.fake()->unique()->numerify('####'),
            'name'          => $name,
            'status'        => 'active',
            'primary_color' => '#111827',
            'accent_color'  => '#f59e0b',
            'logo_url'      => null,
            'settings'      => null,
        ];
    }

    public function suspended(): static
    {
        return $this->state(['status' => 'suspended']);
    }

    public function cancelled(): static
    {
        return $this->state(['status' => 'cancelled']);
    }
}
