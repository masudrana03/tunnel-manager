<?php

declare(strict_types=1);

namespace App\Contracts;

interface PhpVersionServiceInterface
{
    /**
     * @return array<int, string>
     */
    public function getInstalledVersions(): array;

    public function getCliVersion(): string;

    public function getWebVersion(): string;

    public function switchVersion(string $version): void;

    public function getComposerVersion(): string;
}
