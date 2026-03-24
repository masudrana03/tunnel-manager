<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TunnelStatus;
use App\Models\Project;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $projects = Project::query()
            ->with('activeSession')
            ->orderByDesc('pinned')
            ->orderBy('name')
            ->get();

        return Inertia::render('dashboard', [
            'projects' => $projects,
            'stats' => [
                'total' => $projects->count(),
                'running' => $projects->filter(
                    fn (Project $p): bool => $p->activeSession?->status === TunnelStatus::Running
                )->count(),
                'stopped' => $projects->filter(
                    fn (Project $p): bool => $p->activeSession === null
                        || $p->activeSession->status === TunnelStatus::Stopped
                )->count(),
                'error' => $projects->filter(
                    fn (Project $p): bool => $p->activeSession?->status === TunnelStatus::Error
                )->count(),
            ],
        ]);
    }
}
