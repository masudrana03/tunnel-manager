<?php

declare(strict_types=1);

namespace App\Contracts;

interface ValetInstallationServiceInterface
{
    /**
     * Download and install Valet Linux+ from official source.
     */
    public function install(): void;

    /**
     * Completely remove Valet Linux+ from the system.
     */
    public function uninstall(): void;

    /**
     * Uninstall and reinstall Valet Linux+.
     */
    public function reinstall(): void;

    /**
     * Check if Valet is currently installed.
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
