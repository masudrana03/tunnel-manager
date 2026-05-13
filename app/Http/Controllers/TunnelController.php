<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\BuildTrayMenuAction;
use App\Contracts\CloudflaredServiceInterface;
use App\Enums\TunnelStatus;
use App\Models\Project;
use App\Models\TunnelSession;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

final class TunnelController extends Controller
{
    public function __construct(
        private readonly CloudflaredServiceInterface $cloudflared,
    ) {}

    public function start(Project $project): JsonResponse
    {
        $project->load('activeSession');

        if ($project->activeSession !== null) {
            return response()->json(['status' => 'already_running'], 409);
        }

        try {
            $pid = $this->cloudflared->start($project);
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }

        TunnelSession::query()->create([
            'project_id' => $project->id,
            'pid' => $pid,
            'status' => TunnelStatus::Running->value,
            'started_at' => Carbon::now(),
        ]);

        app(BuildTrayMenuAction::class)->execute();

        return response()->json(['status' => TunnelStatus::Running->value, 'pid' => $pid]);
    }

    public function stop(Project $project): JsonResponse
    {
        $project->load('activeSession');
        $session = $project->activeSession;

        if ($session === null) {
            return response()->json(['status' => 'not_running'], 409);
        }

        if ($session->pid !== null) {
            $this->cloudflared->stop($session->pid);
        }

        $logOutput = $this->cloudflared->getLogs($project->id);

        $session->update([
            'status' => TunnelStatus::Stopped->value,
            'stopped_at' => Carbon::now(),
            'log_output' => $logOutput !== '' ? $logOutput : null,
        ]);

        app(BuildTrayMenuAction::class)->execute();

        return response()->json(['status' => TunnelStatus::Stopped->value]);
    }

    public function status(Project $project): JsonResponse
    {
        $project->load('activeSession');
        $session = $project->activeSession;

        if ($session === null) {
            return response()->json([
                'status' => TunnelStatus::Stopped->value,
                'pid' => null,
            ]);
        }

        if ($session->pid !== null && ! $this->cloudflared->isRunning($session->pid)) {
            $session->update([
                'status' => TunnelStatus::Error->value,
                'stopped_at' => Carbon::now(),
            ]);

            return response()->json([
                'status' => TunnelStatus::Error->value,
                'pid' => $session->pid,
            ]);
        }

        $statusValue = $session->status instanceof TunnelStatus
            ? $session->status->value
            : (string) $session->status;

        return response()->json([
            'status' => $statusValue,
            'pid' => $session->pid,
        ]);
    }
}
