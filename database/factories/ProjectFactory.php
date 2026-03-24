<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
final class ProjectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->words(2, true),
            'local_port' => $this->faker->numberBetween(3000, 9000),
            'hostname' => $this->faker->domainName(),
            'tunnel_name' => null,
            'auto_start' => false,
            'pinned' => false,
            'notes' => null,
        ];
    }
}
