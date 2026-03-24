<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Project;
use Native\Laravel\Facades\Notification;

final class SendCrashNotification
{
    public function execute(Project $project): void
    {
        Notification::title('Tunnel Crashed')
            ->message("{$project->name} tunnel has stopped unexpectedly.")
            ->show();
    }
}
