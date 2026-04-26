<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\Collaborator;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Collaborator>
 */
class CollaboratorFactory extends Factory
{
    protected $model = Collaborator::class;

    public function definition(): array
    {
        $name = fake()->unique()->name();

        return [
            'slug'       => Str::slug($name).'-'.Str::random(4),
            'full_name'  => $name,
            'role_label' => fake()->randomElement(['Pastelera principal', 'Dueña', 'Decoradora', 'Repartidor']),
            'status'     => ContentStatus::Draft,
            'sort_order' => fake()->numberBetween(0, 20),
        ];
    }

    public function withTranslation(?string $bio = null): static
    {
        return $this->afterCreating(function (Collaborator $collaborator) use ($bio): void {
            $collaborator->translations()->create([
                'lang_code' => 'es',
                'bio'       => $bio ?? fake()->paragraph(),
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
