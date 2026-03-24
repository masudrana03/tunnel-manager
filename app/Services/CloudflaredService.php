<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\CloudflaredServiceInterface;
use App\Models\Project;
use Symfony\Component\Process\Process;

final class CloudflaredService implements CloudflaredServiceInterface
{
    /**
     * Check if cloudflared is installed on the system.
     */
    public function isInstalled(): bool
    {
        $process = new Process(['which', 'cloudflared']);
        $process->run();

        return $process->isSuccessful();
    }

    /**
     * List all cloudflared named tunnels.
     *
     * @return array<int, array{id: string, name: string, status: string}>
     */
    public function listTunnels(): array
    {
        $process = new Process(['cloudflared', 'tunnel', 'list', '--output', 'json']);
        $process->run();

        if (! $process->isSuccessful()) {
            return [];
        }

        /** @var array<int, array{id: string, name: string, status: string}> */
        $result = json_decode($process->getOutput(), true) ?? [];

        return $result;
    }

    /**
     * Start a cloudflared tunnel for the given project (non-blocking).
     * Stdout/stderr are redirected to a log file.
     *
     * Returns the OS process ID.
     */
    public function start(Project $project): int
    {
        $logFile = storage_path("app/logs/tunnel-{$project->id}.log");

        $command = ['cloudflared', 'tunnel'];

        if ($project->tunnel_name !== null && $project->tunnel_name !== '') {
            $command[] = 'run';
            $command[] = $project->tunnel_name;
        } else {
            $command[] = '--url';
            $command[] = "http://localhost:{$project->local_port}";
        }

        $logHandle = fopen($logFile, 'a');

        $process = new Process($command);
        $process->setOptions(['create_new_console' => false]);
        $process->start(function (string $type, string $data) use ($logHandle): void {
            if ($logHandle !== false) {
                fwrite($logHandle, $data);
            }
        });

        /** @var int */
        $pid = $process->getPid();

        return $pid;
    }

    /**
     * Stop a running cloudflared tunnel by PID.
     */
    public function stop(int $pid): void
    {
        if (function_exists('posix_kill')) {
            posix_kill($pid, SIGTERM);
        } else {
            $process = new Process(['kill', '-TERM', (string) $pid]);
            $process->run();
        }
    }

    /**
     * Check if a process is still running by PID.
     */
    public function isRunning(int $pid): bool
    {
        if (function_exists('posix_kill')) {
            return posix_kill($pid, 0);
        }

        $process = new Process(['kill', '-0', (string) $pid]);
        $process->run();

        return $process->isSuccessful();
    }

    /**
     * Read the accumulated log output for a project's tunnel.
     */
    public function getLogs(int $projectId): string
    {
        $logFile = storage_path("app/logs/tunnel-{$projectId}.log");

        if (! file_exists($logFile)) {
            return '';
        }

        return (string) file_get_contents($logFile);
    }
}
