<?php

declare(strict_types=1);

namespace App\Contracts;

interface SupraServiceInterface
{
    public function isInstalled(): bool;

    public function getVersion(): string;

    public function domain(): string;

    public function startDaemons(): void;

    public function stopDaemons(): void;

    public function restartDaemons(): void;

    /**
     * @return array<string, array{service: string, status: string, enabled: bool}>
     */
    public function getServiceStatus(): array;

    public function getLogs(string $service): string;

    /**
     * @return array<string, mixed>
     */
    public function runDiagnostics(): array;

    public function setDomain(string $tld): void;

    public function setPort(int $port): void;

    /**
     * @return array<string, mixed>
     */
    public function getConfig(): array;

    public function which(): string;

    public function whichPhp(): string;

    /**
     * @return array{driver: string, php: string, phpVersion: string, nginxVersion: string}
     */
    public function getDriverInfo(): array;

    public function update(): void;

    public function isLatest(): bool;

    public function getLatestVersion(): ?string;
}
