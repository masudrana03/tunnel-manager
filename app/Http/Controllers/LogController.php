<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class LogController extends Controller
{
    public function index(Request $request): Response
    {
        $projects = Project::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('logs', [
            'projects' => $projects,
            'selectedProjectId' => $request->query('project'),
        ]);
    }

    public function stream(Project $project): StreamedResponse
    {
        $logFile = storage_path("app/logs/tunnel-{$project->id}.log");

        return response()->stream(function () use ($logFile): void {
            echo "retry: 1000\n\n";
            ob_flush();
            flush();

            if (! file_exists($logFile)) {
                echo 'data: '.json_encode(['line' => 'No log file found. Start the tunnel first.'])."\n\n";
                ob_flush();
                flush();

                return;
            }

            $handle = fopen($logFile, 'r');

            if ($handle === false) {
                echo 'data: '.json_encode(['line' => 'Unable to open log file.'])."\n\n";
                ob_flush();
                flush();

                return;
            }

            while (! feof($handle)) {
                $line = fgets($handle);
                if ($line !== false) {
                    echo 'data: '.json_encode(['line' => rtrim($line)])."\n\n";
                    ob_flush();
                    flush();
                }
            }

            while (true) {
                if (connection_aborted()) {
                    break;
                }

                $line = fgets($handle);
                if ($line !== false) {
                    echo 'data: '.json_encode(['line' => rtrim($line)])."\n\n";
                    ob_flush();
                    flush();
                } else {
                    usleep(200_000);
                    clearstatcache(true, $logFile);
                }
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
