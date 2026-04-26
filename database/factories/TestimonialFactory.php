<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Testimonial>
 */
class TestimonialFactory extends Factory
{
    protected $model = Testimonial::class;

    public function definition(): array
    {
        return [
            'customer_name'  => fake()->name(),
            'customer_title' => fake()->optional()->sentence(3),
            'rating'         => fake()->numberBetween(4, 5),
            'status'         => ContentStatus::Draft,
            'sort_order'     => fake()->numberBetween(0, 20),
        ];
    }

    public function withTranslation(?string $body = null): static
    {
        return $this->afterCreating(function (Testimonial $testimonial) use ($body): void {
            $testimonial->translations()->create([
                'lang_code' => 'es',
                'body'      => $body ?? fake()->paragraph(),
            ]);
        });
    }

    public function published(): static
    {
        return $this->state([
            'status'       => ContentStatus::Published,
            'published_at' => now(),
        ]);
    }
}
