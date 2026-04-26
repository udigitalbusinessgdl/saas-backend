<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\BlogPost;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BlogPost>
 */
class BlogPostFactory extends Factory
{
    protected $model = BlogPost::class;

    public function definition(): array
    {
        $title = fake()->unique()->sentence(4);

        return [
            'slug'   => Str::slug($title).'-'.Str::random(4),
            'status' => ContentStatus::Draft,
        ];
    }

    public function withTranslation(?string $title = null): static
    {
        return $this->afterCreating(function (BlogPost $post) use ($title): void {
            $post->translations()->create([
                'lang_code' => 'es',
                'title'     => $title ?? fake()->sentence(4),
                'subtitle'  => fake()->optional()->sentence(),
                'body'      => fake()->paragraphs(3, true),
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
