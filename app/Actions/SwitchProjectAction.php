<?php

declare(strict_types=1);

namespace App\Actions;

use App\Contracts\CloudflaredServiceInterface;
use App\Models\Project;
use App\Models\TunnelConfig;

final class SwitchProjectAction
{
    public function __construct(
        private readonly CloudflaredServiceInterface $cloudflared,
    ) {}

    public function execute(TunnelConfig $config, Project $project): void
    {
        $this->cloudflared->writeConfig($config, $project);

        if ($config->is_active && $config->pid !== null) {
            $this->cloudflared->stopTunnel($config);
            $pid = $this->cloudflared->startTunnel($config);
            $config->update([
                'active_project_id' => $project->id,
                'pid' => $pid,
                'is_active' => true,
            ]);

            return;
        }

        $config->update(['active_project_id' => $project->id]);
    }
}
