<?php

namespace Database\Factories;

use App\Models\MediaAsset;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MediaAsset>
 */
class MediaAssetFactory extends Factory
{
    protected $model = MediaAsset::class;

    public function definition(): array
    {
        $uuid      = Str::uuid();
        $extension = $this->faker->randomElement(['jpg', 'png', 'webp']);

        return [
            'disk'        => 'r2',
            'path'        => "media/2026/04/{$uuid}.{$extension}",
            'filename'    => $this->faker->word().'.'.$extension,
            'mime_type'   => "image/{$extension}",
            'size'        => $this->faker->numberBetween(10_000, 2_000_000),
            'alt_text'    => null,
            'uploaded_by' => User::factory(),
        ];
    }

    public function withAltText(string $altText): static
    {
        return $this->state(['alt_text' => $altText]);
    }
}
