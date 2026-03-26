<?php

declare(strict_types=1);

namespace App\Contracts;

interface NodeServiceInterface
{
    public function isInstalled(): bool;

    public function isNvmInstalled(): bool;

    public function getNvmVersion(): string;

    public function getNodeVersion(): string;

    public function getNpmVersion(): string;

    public function isYarnInstalled(): bool;

    public function getYarnVersion(): string;

    /**
     * @return array<int, array{version: string, current: bool, lts: string|false}>
     */
    public function getInstalledVersions(): array;

    public function setDefaultVersion(string $version): void;

    public function installVersion(string $version): void;

    public function uninstallVersion(string $version): void;

    public function getDefaultPackageManager(): string;

    public function setDefaultPackageManager(string $manager): void;

    /**
     * @return array<int, array{name: string, version: string}>
     */
    public function listGlobalPackages(string $manager = 'npm'): array;

    public function installGlobalPackage(string $package, string $manager): void;

    public function uninstallGlobalPackage(string $package, string $manager): void;

    public function installYarn(): void;

    public function installNvm(): void;
}
