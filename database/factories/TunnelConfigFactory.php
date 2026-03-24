<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\TunnelConfig;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TunnelConfig>
 */
final class TunnelConfigFactory extends Factory
{
    protected $model = TunnelConfig::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $uuid = $this->faker->uuid();

        return [
            'label' => $this->faker->words(2, true),
            'domain' => $this->faker->domainName(),
            'tunnel_uuid' => $uuid,
            'credentials_path' => '/home/user/.cloudflared/'.$uuid.'.json',
            'is_active' => false,
            'pid' => null,
        ];
    }
}
