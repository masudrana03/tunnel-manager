<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TunnelStatus;
use App\Models\Project;
use App\Models\TunnelSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TunnelSession>
 */
final class TunnelSessionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'pid' => $this->faker->numberBetween(1000, 99999),
            'status' => TunnelStatus::Stopped->value,
            'started_at' => null,
            'stopped_at' => null,
            'log_output' => null,
        ];
    }
}
