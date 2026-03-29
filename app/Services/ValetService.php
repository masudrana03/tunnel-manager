<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\ValetServiceInterface;
use App\Models\AppSetting;
use App\Support\Platform;
use Exception;
use Illuminate\Support\Facades\Crypt;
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

        preg_match('/(?:Laravel Valet|ValetLinux\+)\s+([\d.]+)/', $output, $matches);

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
        $this->runValetCommand('start', 60);
    }

    public function stopDaemons(): void
    {
        $this->runValetCommand('stop', 30);
    }

    public function restartDaemons(): void
    {
        $this->runValetCommand('restart', 60);
    }

    public function getServiceStatus(): array
    {
        return [
            'nginx' => [
                'service' => 'nginx',
                'status' => $this->serviceStatus('nginx'),
                'enabled' => $this->serviceEnabled('nginx'),
            ],
            'php-fpm' => [
                'service' => 'php-fpm',
                'status' => $this->getActivePhpFpmStatus(),
                'enabled' => $this->getActivePhpFpmEnabled(),
            ],
            'dnsmasq' => [
                'service' => 'dnsmasq',
                'status' => $this->serviceStatus('dnsmasq'),
                'enabled' => $this->serviceEnabled('dnsmasq'),
            ],
        ];
    }

    public function getLogs(string $service): string
    {
        $logDir = Platform::isMacos() ? Platform::brewPrefix().'/var/log' : '/var/log';

        return match ($service) {
            'nginx' => $this->readLogFile($logDir.'/nginx/error.log'),
            'php-fpm' => $this->getPhpFpmLog(),
            'dnsmasq' => $this->readLogFile($logDir.'/dnsmasq.log'),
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
            'nginx_running' => $this->serviceIsRunning('nginx'),
            'php_fpm_running' => $this->phpFpmIsRunning(),
            'dnsmasq_running' => $this->serviceIsRunning('dnsmasq'),
        ];
    }

    public function setDomain(string $tld): void
    {
        $this->runValetCommand('domain', 30, [$tld]);
    }

    public function setPort(int $port): void
    {
        $this->runValetCommand('port', 30, [(string) $port]);
    }

    public function getConfig(): array
    {
        $home = $this->getHomeDirectory();
        $configPath = $home.'/'.self::VALET_CONFIG_PATH;

        if (! file_exists($configPath)) {
            return ['domain' => self::DEFAULT_DOMAIN, 'port' => 80];
        }

        $config = json_decode((string) file_get_contents($configPath), true);

        if (! is_array($config)) {
            return ['domain' => self::DEFAULT_DOMAIN, 'port' => 80];
        }

        return [
            'domain' => $config['domain'] ?? $config['tld'] ?? self::DEFAULT_DOMAIN,
            'port' => $config['port'] ?? 80,
        ];
    }

    public function which(): string
    {
        $process = new Process(['valet', 'which']);
        $process->setTimeout(10);
        $process->run();

        if (! $process->isSuccessful()) {
            return 'Unknown';
        }

        return trim($process->getOutput());
    }

    public function whichPhp(): string
    {
        $process = new Process(['valet', 'which-php']);
        $process->setTimeout(10);
        $process->run();

        if (! $process->isSuccessful()) {
            return 'Unknown';
        }

        return trim($process->getOutput());
    }

    /**
     * @return array{driver: string, php: string, phpVersion: string, nginxVersion: string}
     */
    public function getDriverInfo(): array
    {
        $driver = $this->which();
        $phpBinary = $this->whichPhp();

        $phpVersionProcess = new Process([$phpBinary, '--version']);
        $phpVersionProcess->setTimeout(10);
        $phpVersionProcess->run();
        $phpVersion = 'Unknown';

        if ($phpVersionProcess->isSuccessful()) {
            if (preg_match('/PHP (\d+\.\d+\.\d+)/', $phpVersionProcess->getOutput(), $matches)) {
                $phpVersion = $matches[1];
            }
        }

        $nginxProcess = new Process(['nginx', '-v']);
        $nginxProcess->setTimeout(10);
        $nginxProcess->run();
        $nginxVersion = 'Unknown';
        $nginxOutput = $nginxProcess->getErrorOutput() ?: $nginxProcess->getOutput();

        if (preg_match('/nginx\/(\S+)/', $nginxOutput, $matches)) {
            $nginxVersion = $matches[1];
        }

        return [
            'driver' => $driver,
            'php' => $phpBinary,
            'phpVersion' => $phpVersion,
            'nginxVersion' => $nginxVersion,
        ];
    }

    public function update(): void
    {
        $this->runValetCommand('update', 120);
    }

    public function isLatest(): bool
    {
        $current = $this->getVersion();
        $latest = $this->getLatestVersion();

        if ($latest === null) {
            return true;
        }

        return version_compare($current, $latest, '>=');
    }

    public function getLatestVersion(): ?string
    {
        $repo = Platform::isMacos()
            ? 'laravel/valet'
            : 'nicoverbruggen/valet-linux-plus';

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => 'User-Agent: TunnelManager/1.0',
                'timeout' => 10,
            ],
        ]);

        $json = @file_get_contents(
            "https://api.github.com/repos/{$repo}/releases/latest",
            false,
            $context,
        );

        if ($json === false) {
            return null;
        }

        /** @var array{tag_name?: string}|false $data */
        $data = json_decode($json, true);

        if (! is_array($data) || ! isset($data['tag_name'])) {
            return null;
        }

        return ltrim((string) $data['tag_name'], 'v');
    }

    /**
     * Run a valet command, using sudo with stored password on macOS.
     *
     * @param  array<int, string>  $extraArgs
     */
    private function runValetCommand(string $command, int $timeout, array $extraArgs = []): void
    {
        $baseCommand = ['valet', $command, ...$extraArgs];

        if (Platform::isMacos() && in_array($command, ['start', 'stop', 'restart', 'domain', 'port', 'install'], true)) {
            $sudoPassword = $this->getSudoPassword();

            if ($sudoPassword !== null) {
                $process = new Process(['sudo', '-S', ...$baseCommand]);
                $process->setInput($sudoPassword."\n");
            } else {
                $process = new Process($baseCommand);
            }
        } else {
            $process = new Process($baseCommand);
        }

        $process->setTimeout($timeout);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException(
                "Failed to run valet {$command}: ".$process->getErrorOutput()
            );
        }
    }

    private function serviceStatus(string $service): string
    {
        if (Platform::isMacos()) {
            return $this->brewServiceStatus($service);
        }

        return $this->systemctlStatus($service);
    }

    private function serviceEnabled(string $service): bool
    {
        if (Platform::isMacos()) {
            return $this->brewServiceEnabled($service);
        }

        return $this->systemctlEnabled($service);
    }

    private function serviceIsRunning(string $service): bool
    {
        $status = $this->serviceStatus($service);

        return $status === 'active' || str_starts_with($status, 'active');
    }

    /**
     * Parse service status from `brew services list` output.
     */
    private function brewServiceStatus(string $service): string
    {
        $process = new Process(['brew', 'services', 'list']);
        $process->setTimeout(10);
        $process->run();

        if (! $process->isSuccessful()) {
            return 'unknown';
        }

        $output = $process->getOutput();

        if (preg_match('/'.preg_quote($service, '/').'\s+started/i', $output)) {
            return 'active';
        }

        if (preg_match('/'.preg_quote($service, '/').'\s+stopped/i', $output)) {
            return 'inactive';
        }

        if (preg_match('/'.preg_quote($service, '/').'\s+error/i', $output)) {
            return 'failed';
        }

        return 'unknown';
    }

    /**
     * Check if a Homebrew service plist exists (equivalent to "enabled").
     */
    private function brewServiceEnabled(string $service): bool
    {
        $home = $this->getHomeDirectory();
        $pattern = $home.'/Library/LaunchAgents/homebrew.mxcl.'.$service.'*.plist';

        return glob($pattern) !== [];
    }

    private function getActivePhpFpmStatus(): string
    {
        if (Platform::isMacos()) {
            foreach ($this->getPhpVersions() as $version) {
                if (str_starts_with($this->brewServiceStatus("php@{$version}"), 'active')) {
                    return "active ({$version})";
                }
            }

            if (str_starts_with($this->brewServiceStatus('php'), 'active')) {
                return 'active';
            }

            return 'inactive';
        }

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
        if (Platform::isMacos()) {
            foreach ($this->getPhpVersions() as $version) {
                if ($this->brewServiceEnabled("php@{$version}")) {
                    return true;
                }
            }

            return $this->brewServiceEnabled('php');
        }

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
        $logDir = Platform::isMacos() ? Platform::brewPrefix().'/var/log' : '/var/log';

        foreach ($this->getPhpVersions() as $version) {
            $paths = Platform::isMacos()
                ? [
                    $logDir.'/php-fpm.log',
                    $logDir."/php@{$version}.log",
                ]
                : [$logDir."/php{$version}-fpm.log"];

            foreach ($paths as $logPath) {
                if (file_exists($logPath)) {
                    return $this->readLogFile($logPath);
                }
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

    private function getHomeDirectory(): string
    {
        return (string) (getenv('HOME') ?: getenv('USERPROFILE') ?: '');
    }

    private function getSudoPassword(): ?string
    {
        $encrypted = AppSetting::getValue('sudo_password');

        if ($encrypted === null) {
            return null;
        }

        try {
            /** @var string */
            return Crypt::decrypt($encrypted);
        } catch (Exception) {
            return null;
        }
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
}
