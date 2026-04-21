<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductCategory>
 */
class ProductCategoryFactory extends Factory
{
    protected $model = ProductCategory::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'slug'       => Str::slug($name),
            'status'     => ContentStatus::Draft,
            'sort_order' => fake()->numberBetween(0, 10),
        ];
    }

    public function withTranslation(string $name = null): static
    {
        return $this->afterCreating(function (ProductCategory $category) use ($name): void {
            $category->translations()->create([
                'lang_code'   => 'es',
                'name'        => $name ?? fake()->words(2, true),
                'description' => fake()->optional()->sentence(),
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

    public function archived(): static
    {
        return $this->state(['status' => ContentStatus::Archived]);
    }
}
