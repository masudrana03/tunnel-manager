<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MediaCache>
 */
final class MediaCacheFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'path' => $this->faker->filePath(),
            'filename' => $this->faker->word().'.'.$this->faker->fileExtension(),
            'directory' => $this->faker->filePath(),
            'type' => $this->faker->randomElement(['image', 'video']),
            'extension' => $this->faker->fileExtension(),
            'size' => $this->faker->numberBetween(1000, 10000000),
            'width' => $this->faker->numberBetween(800, 4000),
            'height' => $this->faker->numberBetween(600, 3000),
            'taken_at' => $this->faker->dateTime(),
            'exif' => null,
        ];
    }
}
