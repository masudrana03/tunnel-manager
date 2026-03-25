<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\ValetServiceInterface;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Process\Process;

final class ValetService implements ValetServiceInterface
{
    private const VALET_CONFIG_PATH = '.config/valet/config.json';

    private const DEFAULT_DOMAIN = 'test';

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

    public function getVersion(): string
    {
        $process = new Process(['valet', '--version']);
        $process->setTimeout(10);
        $process->run();

        if (! $process->isSuccessful()) {
            return 'Unknown';
        }

        $output = $process->getOutput();

        preg_match('/Laravel Valet ([\d.]+)/', $output, $matches);

        return $matches[1] ?? 'Unknown';
    }

    public function domain(): string
    {
        $home = $this->getHomeDirectory();
        $configPath = $home.'/'.self::VALET_CONFIG_PATH;

        if (! file_exists($configPath)) {
            return self::DEFAULT_DOMAIN;
        }

        $config = json_decode((string) file_get_contents($configPath), true);

        if (! is_array($config) || ! isset($config['domain'])) {
            return self::DEFAULT_DOMAIN;
        }

        return $config['domain'];
    }

    public function startDaemons(): void
    {
        $process = new Process(['valet', 'start']);
        $process->setTimeout(60);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to start Valet daemons: '.$process->getErrorOutput());
        }
    }

    public function stopDaemons(): void
    {
        $process = new Process(['valet', 'stop']);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to stop Valet daemons: '.$process->getErrorOutput());
        }
    }

    public function restartDaemons(): void
    {
        $process = new Process(['valet', 'restart']);
        $process->setTimeout(60);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to restart Valet daemons: '.$process->getErrorOutput());
        }
    }

    public function getServiceStatus(): array
    {
        return [
            'nginx' => [
                'service' => 'nginx',
                'status' => $this->systemctlStatus('nginx'),
                'enabled' => $this->systemctlEnabled('nginx'),
            ],
            'php-fpm' => [
                'service' => 'php-fpm',
                'status' => $this->getActivePhpFpmStatus(),
                'enabled' => $this->getActivePhpFpmEnabled(),
            ],
            'dnsmasq' => [
                'service' => 'dnsmasq',
                'status' => $this->systemctlStatus('dnsmasq'),
                'enabled' => $this->systemctlEnabled('dnsmasq'),
            ],
        ];
    }

    public function getLogs(string $service): string
    {
        return match ($service) {
            'nginx' => $this->readLogFile('/var/log/nginx/error.log'),
            'php-fpm' => $this->getPhpFpmLog(),
            'dnsmasq' => $this->readLogFile('/var/log/dnsmasq.log'),
            default => throw new InvalidArgumentException("Unknown service: {$service}"),
        };
    }

    public function runDiagnostics(): array
    {
        $process = new Process(['valet', 'diagnose']);
        $process->setTimeout(60);
        $process->run();

        $output = $process->getOutput().$process->getErrorOutput();

        return [
            'raw' => $output,
            'valet_installed' => $this->isInstalled(),
            'valet_config_exists' => $this->valetConfigExists(),
            'nginx_running' => $this->systemctlIsRunning('nginx'),
            'php_fpm_running' => $this->phpFpmIsRunning(),
            'dnsmasq_running' => $this->systemctlIsRunning('dnsmasq'),
        ];
    }

    private function getHomeDirectory(): string
    {
        return (string) (getenv('HOME') ?: getenv('USERPROFILE') ?: '');
    }

    private function systemctlStatus(string $service): string
    {
        $process = new Process(['systemctl', 'is-active', $service]);
        $process->setTimeout(5);
        $process->run();

        if ($process->isSuccessful()) {
            return trim($process->getOutput());
        }

        return 'inactive';
    }

    private function systemctlEnabled(string $service): bool
    {
        $process = new Process(['systemctl', 'is-enabled', $service]);
        $process->setTimeout(5);
        $process->run();

        return $process->isSuccessful();
    }

    private function systemctlIsRunning(string $service): bool
    {
        return $this->systemctlStatus($service) === 'active';
    }

    private function getActivePhpFpmStatus(): string
    {
        foreach ($this->getPhpVersions() as $version) {
            $status = $this->systemctlStatus("php{$version}-fpm");
            if ($status === 'active') {
                return "active ({$version})";
            }
        }

        return 'inactive';
    }

    private function getActivePhpFpmEnabled(): bool
    {
        foreach ($this->getPhpVersions() as $version) {
            if ($this->systemctlEnabled("php{$version}-fpm")) {
                return true;
            }
        }

        return false;
    }

    private function phpFpmIsRunning(): bool
    {
        return str_starts_with($this->getActivePhpFpmStatus(), 'active');
    }

    /**
     * @return array<int, string>
     */
    private function getPhpVersions(): array
    {
        return ['8.4', '8.3', '8.2', '8.1', '8.0', '7.4'];
    }

    private function getPhpFpmLog(): string
    {
        foreach ($this->getPhpVersions() as $version) {
            $logPath = "/var/log/php{$version}-fpm.log";
            if (file_exists($logPath)) {
                return $this->readLogFile($logPath);
            }
        }

        return 'PHP-FPM log file not found.';
    }

    private function readLogFile(string $path): string
    {
        if (! file_exists($path)) {
            return "Log file not found: {$path}";
        }

        $content = (string) file_get_contents($path);

        // Return last 1000 lines to avoid huge responses
        $lines = explode("\n", $content);
        $lastLines = array_slice($lines, -1000);

        return implode("\n", $lastLines);
    }

    private function valetConfigExists(): bool
    {
        $home = $this->getHomeDirectory();

        return $home !== '' && file_exists($home.'/'.self::VALET_CONFIG_PATH);
    }
}
