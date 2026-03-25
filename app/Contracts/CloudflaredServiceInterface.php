<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Project;
use App\Models\TunnelConfig;

interface CloudflaredServiceInterface
{
    public function isInstalled(): bool;

    public function getVersion(): string;

    public function install(): void;

    /**
     * @return array<int, array{id: string, name: string, status: string}>
     */
    public function listTunnels(): array;

    public function isLoggedIn(): bool;

    public function login(): void;

    public function getLoginUrl(): ?string;

    public function getLoginError(): ?string;

    /**
     * @return array{uuid: string, credentials_path: string}
     */
    public function createTunnel(string $name): array;

    public function routeDns(string $tunnelName, string $domain): void;

    public function writeConfig(TunnelConfig $config, ?Project $project): void;

    public function start(Project $project): int;

    public function startTunnel(TunnelConfig $config): int;

    public function stop(int $pid): void;

    public function stopTunnel(TunnelConfig $config): void;

    public function isRunning(int $pid): bool;

    public function getLogs(int $projectId): string;
}
