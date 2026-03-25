<?php

declare(strict_types=1);

namespace App\Contracts;

interface ValetServiceInterface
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
}
