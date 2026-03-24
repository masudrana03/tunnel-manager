<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\TunnelStatus;
use App\Models\Project;
use Native\Laravel\Facades\Tray;
use Native\Laravel\Menu\Menu;

final class BuildTrayMenuAction
{
    public function execute(): void
    {
        $projects = Project::query()
            ->with('activeSession')
            ->orderBy('name')
            ->get();

        $hasError = false;
        $hasRunning = false;

        /** @var array<int, array{label: string, url: string}> $menuItems */
        $menuItems = [];

        foreach ($projects as $project) {
            $sessionStatus = $project->activeSession?->status;
            $projectIsRunning = false;

            if ($sessionStatus instanceof TunnelStatus) {
                if ($sessionStatus === TunnelStatus::Error) {
                    $hasError = true;
                } elseif ($sessionStatus === TunnelStatus::Running) {
                    $hasRunning = true;
                    $projectIsRunning = true;
                }
            }

            $menuItems[] = [
                'label' => $project->name.' — '.($projectIsRunning ? 'Stop' : 'Start'),
                'url' => $projectIsRunning
                    ? url("/tunnels/{$project->id}/stop")
                    : url("/tunnels/{$project->id}/start"),
            ];
        }

        $icon = match (true) {
            $hasError => resource_path('images/tray-error.png'),
            $hasRunning => resource_path('images/tray-running.png'),
            default => resource_path('images/tray-idle.png'),
        };

        $menu = Menu::make(); // @phpstan-ignore-line — NativePHP has no PHPStan stubs
        $menu->link(url('/dashboard'), 'Open TunnelManager');
        $menu->separator();

        foreach ($menuItems as $item) {
            $menu->link($item['url'], $item['label']);
        }

        $menu->separator();
        $menu->quit();

        Tray::create($icon) // @phpstan-ignore-line — NativePHP has no PHPStan stubs
            ->label('')
            ->menu($menu);
    }
}
