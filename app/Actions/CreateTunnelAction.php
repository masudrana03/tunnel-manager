<?php

declare(strict_types=1);

namespace App\Actions;

use App\Contracts\CloudflaredServiceInterface;
use App\Models\AppSetting;
use App\Models\TunnelConfig;
use Exception;
use RuntimeException;

final class CreateTunnelAction
{
    public function __construct(
        private readonly CloudflaredServiceInterface $cloudflared,
    ) {}

    public function execute(string $name, string $domain, string $label): TunnelConfig
    {
        try {
            $result = $this->cloudflared->createTunnel($name);
        } catch (Exception $e) {
            throw new RuntimeException('Failed to create tunnel: '.$e->getMessage(), 0, $e);
        }

        $uuid = $result['uuid'] ?? '';
        if ($uuid === '') {
            throw new RuntimeException('Tunnel created but UUID was empty');
        }

        try {
            $this->cloudflared->routeDns($name, $domain);
        } catch (Exception $e) {
            throw new RuntimeException('Failed to route DNS: '.$e->getMessage(), 0, $e);
        }

        $config = TunnelConfig::query()->create([
            'label' => $label,
            'domain' => $domain,
            'tunnel_uuid' => $uuid,
            'credentials_path' => $result['credentials_path'] ?? '',
        ]);

        try {
            $this->cloudflared->writeConfig($config, null);
        } catch (Exception $e) {
            throw new RuntimeException('Failed to write config: '.$e->getMessage(), 0, $e);
        }

        AppSetting::setValue('setup_complete', 'true');

        return $config;
    }
}
