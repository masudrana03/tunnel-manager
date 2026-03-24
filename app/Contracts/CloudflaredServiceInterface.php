<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Project;

interface CloudflaredServiceInterface
{
    public function isInstalled(): bool;

    /**
     * @return array<int, array{id: string, name: string, status: string}>
     */
    public function listTunnels(): array;

    public function start(Project $project): int;

    public function stop(int $pid): void;

    public function isRunning(int $pid): bool;

    public function getLogs(int $projectId): string;
}
