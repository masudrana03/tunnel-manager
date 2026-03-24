<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\SwitchProjectAction;
use App\Contracts\CloudflaredServiceInterface;
use App\Models\Project;
use App\Models\TunnelConfig;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

final class TunnelConfigController extends Controller
{
    public function __construct(
        private readonly CloudflaredServiceInterface $cloudflared,
    ) {}

    public function index(): Response
    {
        $configs = TunnelConfig::query()
            ->with('activeProject')
            ->orderBy('label')
            ->get();

        $projects = Project::query()->orderBy('name')->get();

        return Inertia::render('tunnels/index', [
            'configs' => $configs,
            'projects' => $projects,
        ]);
    }

    public function start(TunnelConfig $config): JsonResponse
    {
        if ($config->is_active) {
            return response()->json(['status' => 'already_running'], 409);
        }

        $pid = $this->cloudflared->startTunnel($config);

        $config->update([
            'is_active' => true,
            'pid' => $pid,
        ]);

        return response()->json(['status' => 'running', 'pid' => $pid]);
    }

    public function stop(TunnelConfig $config): JsonResponse
    {
        if (! $config->is_active) {
            return response()->json(['status' => 'not_running'], 409);
        }

        $this->cloudflared->stopTunnel($config);

        $config->update([
            'is_active' => false,
            'pid' => null,
        ]);

        return response()->json(['status' => 'stopped']);
    }

    public function switch(TunnelConfig $config, Project $project): JsonResponse
    {
        app(SwitchProjectAction::class)->execute($config, $project);

        $config->refresh();

        return response()->json([
            'status' => 'switched',
            'active_project' => $config->activeProject,
        ]);
    }
}
