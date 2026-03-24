<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\BuildTrayMenuAction;
use App\Actions\SendCrashNotification;
use App\Contracts\CloudflaredServiceInterface;
use App\Enums\TunnelStatus;
use App\Models\TunnelSession;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;

final class WatchdogJob implements ShouldQueue
{
    use Queueable;

    public function handle(CloudflaredServiceInterface $cloudflared): void
    {
        $runningSessions = TunnelSession::query()
            ->where('status', TunnelStatus::Running->value)
            ->with('project')
            ->get();

        $hasCrashed = false;

        foreach ($runningSessions as $session) {
            if ($session->pid === null || ! $cloudflared->isRunning($session->pid)) {
                $session->update([
                    'status' => TunnelStatus::Error->value,
                    'stopped_at' => Carbon::now(),
                ]);

                if ($session->project !== null) {
                    app(SendCrashNotification::class)->execute($session->project);
                }

                $hasCrashed = true;
            }
        }

        if ($hasCrashed) {
            app(BuildTrayMenuAction::class)->execute();
        }
    }
}
