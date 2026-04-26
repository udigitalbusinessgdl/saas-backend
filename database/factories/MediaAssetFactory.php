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
        $uuid = Str::uuid();
        // Pares (extensión, MIME canónico). image/jpeg es el oficial — image/jpg
        // no es estándar y rompe validaciones que comparan MIME real.
        $kinds = [
            ['ext' => 'jpg',  'mime' => 'image/jpeg'],
            ['ext' => 'png',  'mime' => 'image/png'],
            ['ext' => 'webp', 'mime' => 'image/webp'],
        ];
        $kind = $this->faker->randomElement($kinds);

        return [
            'disk'        => 'r2',
            'path'        => "media/2026/04/{$uuid}.{$kind['ext']}",
            'filename'    => $this->faker->word().'.'.$kind['ext'],
            'mime_type'   => $kind['mime'],
            'size'        => $this->faker->numberBetween(10_000, 2_000_000),
            'alt_text'    => null,
            'uploaded_by' => User::factory(),
        ];
    }

    public function video(): static
    {
        $uuid = Str::uuid();
        return $this->state([
            'path'      => "media/2026/04/{$uuid}.mp4",
            'filename'  => $this->faker->word().'.mp4',
            'mime_type' => 'video/mp4',
            'size'      => 5_000_000,
        ]);
    }

    public function withAltText(string $altText): static
    {
        return $this->state(['alt_text' => $altText]);
    }
}
