<?php

declare(strict_types=1);

namespace App\Actions;

use App\Contracts\CloudflaredServiceInterface;
use App\Models\AppSetting;
use App\Models\TunnelConfig;

final class CreateTunnelAction
{
    public function __construct(
        private readonly CloudflaredServiceInterface $cloudflared,
    ) {}

    public function execute(string $name, string $domain, string $label): TunnelConfig
    {
        $result = $this->cloudflared->createTunnel($name);

        $this->cloudflared->routeDns($name, $domain);

        $config = TunnelConfig::query()->create([
            'label' => $label,
            'domain' => $domain,
            'tunnel_uuid' => $result['uuid'],
            'credentials_path' => $result['credentials_path'],
        ]);

        $this->cloudflared->writeConfig($config, null);

        AppSetting::setValue('setup_complete', 'true');

        return $config;
    }
}
