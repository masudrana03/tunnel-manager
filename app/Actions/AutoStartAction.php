<?php

declare(strict_types=1);

namespace App\Actions;

use App\Contracts\CloudflaredServiceInterface;
use App\Enums\TunnelStatus;
use App\Models\Project;
use App\Models\TunnelSession;
use Illuminate\Support\Carbon;
use Throwable;

final class AutoStartAction
{
    public function __construct(
        private readonly CloudflaredServiceInterface $cloudflared,
    ) {}

    public function execute(): void
    {
        if (! $this->cloudflared->isInstalled()) {
            return;
        }

        $projects = Project::query()
            ->where('auto_start', true)
            ->doesntHave('activeSession')
            ->get();

        foreach ($projects as $project) {
            try {
                $pid = $this->cloudflared->start($project);

                TunnelSession::query()->create([
                    'project_id' => $project->id,
                    'pid' => $pid,
                    'status' => TunnelStatus::Running->value,
                    'started_at' => Carbon::now(),
                ]);
            } catch (Throwable) {
                // Continue with next project if one fails to start
            }
        }
    }
}
