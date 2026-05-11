<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'slug'                => Str::slug($name),
            'sku'                 => strtoupper(fake()->bothify('??-####')),
            'price'               => fake()->randomFloat(2, 50, 2000),
            'status'              => ContentStatus::Draft,
            'sort_order'          => fake()->numberBetween(0, 20),
            'product_category_id' => null,
            'product_type_id'     => null,
            'attributes'          => null,
        ];
    }

    public function withTranslation(string $name = null, string $langCode = 'es'): static
    {
        return $this->afterCreating(function (Product $product) use ($name, $langCode): void {
            $product->translations()->create([
                'lang_code'   => $langCode,
                'name'        => $name ?? fake()->words(3, true),
                'description' => fake()->optional()->paragraph(),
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
