<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\SupraInstallationServiceInterface;
use App\Services\Native\SetupService;
use RuntimeException;

class SupraInstallationService implements SupraInstallationServiceInterface
{
    public function __construct(
        private readonly SetupService $setup,
    ) {}

    public function install(): void
    {
        $result = $this->setup->install();

        if (! $result['success']) {
            $error = $result['error'] ?? 'Unknown error';
            throw new RuntimeException("Installation failed: {$error}");
        }
    }

    public function uninstall(): void
    {
        $result = $this->setup->uninstall();

        if (! $result['success']) {
            $error = $result['error'] ?? 'Unknown error';
            throw new RuntimeException("Uninstallation failed: {$error}");
        }
    }

    public function reinstall(): void
    {
        $this->uninstall();
        $this->install();
    }

    public function isInstalled(): bool
    {
        return $this->setup->isInstalled();
    }

    public function getInstallerUrl(): string
    {
        return 'native://setup';
    }

    public function downloadInstaller(): string
    {
        return 'native://setup';
    }

    public function checkRequirements(): array
    {
        return $this->setup->checkRequirements();
    }
}
