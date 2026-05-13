<?php

declare(strict_types=1);

namespace App\Contracts;

interface SupraInstallationServiceInterface
{
    /**
     * Download and install Supra from official source.
     */
    public function install(): void;

    /**
     * Completely remove Supra from the system.
     */
    public function uninstall(): void;

    /**
     * Uninstall and reinstall Supra.
     */
    public function reinstall(): void;

    /**
     * Check if Supra is currently installed.
     */
    public function isInstalled(): bool;

    /**
     * Get the download URL for the installer script.
     */
    public function getInstallerUrl(): string;

    /**
     * Download the installer script to a temporary location.
     *
     * @return string Path to downloaded installer
     */
    public function downloadInstaller(): string;

    /**
     * Get installation requirements status.
     *
     * @return array<string, array{name: string, installed: bool, version: string|null, required: string}>
     */
    public function checkRequirements(): array;
}
