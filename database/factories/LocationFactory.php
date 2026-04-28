<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    protected $model = Location::class;

    public function definition(): array
    {
        return [
            'slug'         => 'loc-'.fake()->unique()->numerify('####'),
            'address'      => fake()->streetAddress(),
            'city'         => fake()->city(),
            'state'        => 'CDMX',
            'country_code' => 'MX',
            'is_primary'   => false,
            'phones'       => [fake()->numerify('55########')],
            'status'       => ContentStatus::Published,
            'sort_order'   => 0,
            'published_at' => now(),
        ];
    }
}
