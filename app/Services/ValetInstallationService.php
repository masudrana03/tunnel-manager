<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\ValetInstallationServiceInterface;
use RuntimeException;
use Symfony\Component\Process\Process;

final class ValetInstallationService implements ValetInstallationServiceInterface
{
    private const VALET_INSTALLER_URL = 'https://valetlinux.plus/install';

    private const VALET_CONFIG_PATH = '.config/valet';

    public function install(): void
    {
        if ($this->isInstalled()) {
            throw new RuntimeException('Valet is already installed. Use reinstall to update.');
        }

        $installerPath = $this->downloadInstaller();

        if (! file_exists($installerPath)) {
            throw new RuntimeException("Installer not found at: {$installerPath}");
        }

        // Make installer executable
        chmod($installerPath, 0755);

        // Run installer
        $process = new Process([PHP_BINARY, $installerPath]);
        $process->setTimeout(300); // 5 minutes
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException(
                'Installation failed: '.$process->getErrorOutput()
            );
        }
    }

    public function uninstall(): void
    {
        if (! $this->isInstalled()) {
            throw new RuntimeException('Valet is not installed.');
        }

        // Stop all Valet services first
        $process = new Process(['valet', 'stop']);
        $process->setTimeout(60);
        $process->run();

        // Remove Valet via composer
        $process = new Process(['composer', 'global', 'remove', 'laravel/valet']);
        $process->setTimeout(120);
        $process->run();

        // Remove Valet configuration directory
        $home = $this->getHomeDirectory();
        $configPath = $home.'/'.self::VALET_CONFIG_PATH;

        if (is_dir($configPath)) {
            $process = new Process(['rm', '-rf', $configPath]);
            $process->setTimeout(30);
            $process->run();

            if (! $process->isSuccessful()) {
                throw new RuntimeException('Failed to remove Valet configuration directory.');
            }
        }
    }

    public function reinstall(): void
    {
        $this->uninstall();
        $this->install();
    }

    public function isInstalled(): bool
    {
        $process = new Process(['which', 'valet']);
        $process->run();

        if (! $process->isSuccessful()) {
            return false;
        }

        $binary = trim($process->getOutput());

        return $binary !== '' && file_exists($binary);
    }

    public function getInstallerUrl(): string
    {
        return self::VALET_INSTALLER_URL;
    }

    public function downloadInstaller(): string
    {
        $tmpPath = sys_get_temp_dir().'/valet-installer-'.time().'.php';

        // Check if wget is available
        $wgetProcess = new Process(['which', 'wget']);
        $wgetProcess->run();
        $hasWget = $wgetProcess->isSuccessful();

        // Check if curl is available
        $curlProcess = new Process(['which', 'curl']);
        $curlProcess->run();
        $hasCurl = $curlProcess->isSuccessful();

        if (! $hasWget && ! $hasCurl) {
            throw new RuntimeException('Neither wget nor curl is available. Please install one of them.');
        }

        if ($hasWget) {
            $process = new Process([
                'wget',
                '-O',
                $tmpPath,
                self::VALET_INSTALLER_URL,
            ]);
        } else {
            $process = new Process([
                'curl',
                '-o',
                $tmpPath,
                self::VALET_INSTALLER_URL,
            ]);
        }

        $process->setTimeout(60);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to download installer: '.$process->getErrorOutput());
        }

        if (! file_exists($tmpPath)) {
            throw new RuntimeException("Installer file not created at: {$tmpPath}");
        }

        return $tmpPath;
    }

    public function checkRequirements(): array
    {
        return [
            'php' => [
                'name' => 'PHP',
                'installed' => $this->checkPhp(),
                'version' => PHP_VERSION,
                'required' => '>= 8.1',
            ],
            'composer' => [
                'name' => 'Composer',
                'installed' => $this->checkComposer(),
                'version' => $this->getComposerVersion(),
                'required' => '>= 2.0',
            ],
            'nginx' => [
                'name' => 'Nginx',
                'installed' => $this->checkNginx(),
                'version' => null,
                'required' => 'For web server',
            ],
            'php_fpm' => [
                'name' => 'PHP-FPM',
                'installed' => $this->checkPhpFpm(),
                'version' => null,
                'required' => 'For PHP processing',
            ],
            'dnsmasq' => [
                'name' => 'Dnsmasq',
                'installed' => $this->checkDnsmasq(),
                'version' => null,
                'required' => 'For DNS resolution',
            ],
            'wget_or_curl' => [
                'name' => 'wget or curl',
                'installed' => $this->checkWgetOrCurl(),
                'version' => null,
                'required' => 'For downloading installer',
            ],
            'sudo_access' => [
                'name' => 'Sudo access',
                'installed' => $this->checkSudoAccess(),
                'version' => null,
                'required' => 'For service management',
            ],
        ];
    }

    private function checkPhp(): bool
    {
        return version_compare(PHP_VERSION, '8.1.0', '>=');
    }

    private function checkComposer(): bool
    {
        $process = new Process(['composer', '--version']);
        $process->setTimeout(10);
        $process->run();

        return $process->isSuccessful();
    }

    private function getComposerVersion(): ?string
    {
        $process = new Process(['composer', '--version']);
        $process->setTimeout(10);
        $process->run();

        if ($process->isSuccessful()) {
            preg_match('/(\d+\.\d+\.\d+)/', $process->getOutput(), $matches);

            return $matches[1] ?? null;
        }

        return null;
    }

    private function checkNginx(): bool
    {
        $process = new Process(['which', 'nginx']);
        $process->run();

        return $process->isSuccessful();
    }

    private function checkPhpFpm(): bool
    {
        foreach (['8.4', '8.3', '8.2', '8.1'] as $version) {
            $process = new Process(['which', "php-fpm{$version}"]);
            $process->run();
            if ($process->isSuccessful()) {
                return true;
            }
        }

        return false;
    }

    private function checkDnsmasq(): bool
    {
        $process = new Process(['which', 'dnsmasq']);
        $process->run();

        return $process->isSuccessful();
    }

    private function checkWgetOrCurl(): bool
    {
        $wget = new Process(['which', 'wget']);
        $wget->run();

        $curl = new Process(['which', 'curl']);
        $curl->run();

        return $wget->isSuccessful() || $curl->isSuccessful();
    }

    private function checkSudoAccess(): bool
    {
        $process = new Process(['sudo', '-n', 'true']);
        $process->setTimeout(5);
        $process->run();

        return $process->isSuccessful();
    }

    private function getHomeDirectory(): string
    {
        return (string) (getenv('HOME') ?: getenv('USERPROFILE') ?: '');
    }
}
