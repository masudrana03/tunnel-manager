<?php

declare(strict_types=1);

namespace App\Services\Native;

use App\Services\SupraLoggerService;

class ServerService
{
    private const SERVICES = ['nginx', 'php-fpm', 'dnsmasq'];

    public function __construct(
        private readonly SupraConfigRepository $config,
        private readonly SystemService $system,
        private readonly FileSystemHelper $fs,
        private readonly NginxConfigManager $nginx,
        private readonly DnsMasqService $dns,
        private readonly PhpFpmService $phpFpm,
        private readonly SupraLoggerService $logger,
    ) {}

    /**
     * Start all services: nginx + php-fpm + dnsmasq.
     */
    public function start(): array
    {
        $results = [];
        $phpVersion = $this->config->getPhpVersion() ?? '8.3';
        $phpFpmService = "php{$phpVersion}-fpm";

        $services = ['nginx', $phpFpmService, 'dnsmasq'];

        foreach ($services as $service) {
            $results[$service] = $this->system->start($service);
        }

        $result = [
            'started' => ! in_array(false, $results, true),
            'services' => $results,
        ];

        if ($result['started']) {
            $this->logger->serviceStarted('supra-services');
        }

        return $result;
    }

    /**
     * Stop all services.
     */
    public function stop(): array
    {
        $results = [];
        $phpVersion = $this->config->getPhpVersion() ?? '8.3';
        $phpFpmService = "php{$phpVersion}-fpm";

        // dnsmasq is intentionally excluded — it must keep running so system
        // DNS (127.0.0.1) continues to resolve after TM stops.
        $services = ['nginx', $phpFpmService];

        foreach ($services as $service) {
            $results[$service] = $this->system->stop($service);
        }

        $result = [
            'stopped' => ! in_array(false, $results, true),
            'services' => $results,
            'note' => 'dnsmasq kept running for DNS resolution',
        ];

        if ($result['stopped']) {
            $this->logger->serviceStopped('supra-services');
        }

        return $result;
    }

    /**
     * Restart all services.
     */
    public function restart(): array
    {
        $results = [];
        $phpVersion = $this->config->getPhpVersion() ?? '8.3';
        $phpFpmService = "php{$phpVersion}-fpm";

        $services = ['nginx', $phpFpmService, 'dnsmasq'];

        foreach ($services as $service) {
            $results[$service] = $this->system->restart($service);
        }

        $result = [
            'restarted' => ! in_array(false, $results, true),
            'services' => $results,
        ];

        if ($result['restarted']) {
            $this->logger->serviceStarted('supra-services');
        }

        return $result;
    }

    /**
     * Get status of all services.
     *
     * @return array{all_running: bool, services: array<string, array{running: bool, enabled: bool, status: string}>}
     */
    public function status(): array
    {
        $phpVersion = $this->config->getPhpVersion() ?? '8.3';
        $phpFpmService = "php{$phpVersion}-fpm";

        $services = ['nginx', $phpFpmService, 'dnsmasq'];
        $statuses = [];
        $allRunning = true;

        foreach ($services as $service) {
            $running = $this->system->isActive($service);
            $enabled = $this->system->isEnabled($service);

            if (! $running) {
                $allRunning = false;
            }

            $statuses[$service] = [
                'running' => $running,
                'enabled' => $enabled,
                'status' => $running ? 'running' : 'stopped',
            ];
        }

        return [
            'all_running' => $allRunning,
            'services' => $statuses,
        ];
    }

    /**
     * Read log file contents for a service.
     *
     * @return array{service: string, log: string, lines: int}
     */
    public function getLogs(string $service, int $lines = 100): array
    {
        $logPaths = $this->resolveLogPaths($service);
        $logContent = '';

        foreach ($logPaths as $path) {
            if ($this->fs->exists($path)) {
                $content = $this->fs->get($path);
                $logContent .= $content."\n";
            }
        }

        if ($logContent === '') {
            return [
                'service' => $service,
                'log' => "No logs found for {$service}",
                'lines' => 0,
            ];
        }

        // Get last N lines
        $allLines = explode("\n", trim($logContent));
        $lastLines = array_slice($allLines, -$lines);

        return [
            'service' => $service,
            'log' => implode("\n", $lastLines),
            'lines' => count($lastLines),
        ];
    }

    /**
     * Run diagnostic checks on the server.
     *
     * @return array{healthy: bool, checks: array<string, array{status: string, message: string}>}
     */
    public function runDiagnostics(): array
    {
        $checks = [];
        $healthy = true;

        // 1. Check config exists
        $configExists = $this->fs->exists($this->config->configPath());
        $checks['config'] = [
            'status' => $configExists ? 'pass' : 'fail',
            'message' => $configExists
                ? 'Config file exists at '.$this->config->configPath()
                : 'Config file missing at '.$this->config->configPath(),
        ];
        if (! $configExists) {
            $healthy = false;
        }

        // 2. Check services running
        $status = $this->status();
        foreach ($status['services'] as $name => $info) {
            $checks["service_{$name}"] = [
                'status' => $info['running'] ? 'pass' : 'fail',
                'message' => $info['running']
                    ? "{$name} is running"
                    : "{$name} is NOT running",
            ];
            if (! $info['running']) {
                $healthy = false;
            }
        }

        // 3. Check nginx config is valid
        $nginxValid = $this->validateNginxConfig();
        $checks['nginx_config'] = [
            'status' => $nginxValid ? 'pass' : 'fail',
            'message' => $nginxValid
                ? 'Nginx configuration is valid'
                : 'Nginx configuration has errors',
        ];
        if (! $nginxValid) {
            $healthy = false;
        }

        // 4. Check DNS resolution
        $domain = $this->config->getDomain();
        $dnsResolving = $this->checkDnsResolution($domain);
        $checks['dns'] = [
            'status' => $dnsResolving ? 'pass' : 'warn',
            'message' => $dnsResolving
                ? "*.{$domain} resolves to 127.0.0.1"
                : "*.{$domain} does NOT resolve to 127.0.0.1",
        ];

        // 5. Check Sites directory
        $sitesDir = $this->config->sitesPath();
        $sitesDirExists = $this->fs->isDir($sitesDir);
        $checks['sites_dir'] = [
            'status' => $sitesDirExists ? 'pass' : 'fail',
            'message' => $sitesDirExists
                ? "Sites directory exists at {$sitesDir}"
                : "Sites directory missing at {$sitesDir}",
        ];
        if (! $sitesDirExists) {
            $healthy = false;
        }

        // 6. Check Certificates directory
        $certDir = $this->config->certificatesPath();
        $certDirExists = $this->fs->isDir($certDir);
        $checks['certs_dir'] = [
            'status' => $certDirExists ? 'pass' : 'warn',
            'message' => $certDirExists
                ? "Certificates directory exists at {$certDir}"
                : "Certificates directory missing at {$certDir}",
        ];

        // 7. Check PHP version
        $phpVersion = $this->config->getPhpVersion();
        $checks['php_version'] = [
            'status' => $phpVersion ? 'pass' : 'warn',
            'message' => $phpVersion
                ? "PHP version set to {$phpVersion}"
                : 'PHP version not configured (defaulting to 8.3)',
        ];

        foreach ($checks as $checkName => $info) {
            $this->logger->diagnosticRun($checkName, $info['status'], $info['message']);
        }

        return [
            'healthy' => $healthy,
            'checks' => $checks,
        ];
    }

    /**
     * Get the list of managed services.
     *
     * @return string[]
     */
    public function managedServices(): array
    {
        $phpVersion = $this->config->getPhpVersion() ?? '8.3';

        return [
            'nginx',
            "php{$phpVersion}-fpm",
            'dnsmasq',
        ];
    }

    // --- Helpers ---

    /**
     * Validate nginx configuration.
     */
    private function validateNginxConfig(): bool
    {
        exec('sudo nginx -t 2>&1', $output, $exitCode);

        return $exitCode === 0;
    }

    /**
     * Check if *.domain resolves to 127.0.0.1.
     */
    private function checkDnsResolution(string $domain): bool
    {
        $testHost = "supra-diagnostic-check.{$domain}";
        exec("getent hosts {$testHost} 2>/dev/null", $output, $exitCode);

        if ($exitCode !== 0 || empty($output)) {
            return false;
        }

        $parts = preg_split('/\s+/', trim($output[0]));

        return isset($parts[0]) && $parts[0] === '127.0.0.1';
    }

    /**
     * Resolve log file paths for a service.
     *
     * @return string[]
     */
    private function resolveLogPaths(string $service): array
    {
        $logPath = $this->config->logPath();

        return match ($service) {
            'nginx' => [
                '/var/log/nginx/error.log',
                '/var/log/nginx/access.log',
                "{$logPath}/nginx-error.log",
            ],
            default => [
                '/var/log/php-fpm/error.log',
                "/var/log/php{$this->config->getPhpVersion()}-fpm.log",
            ],
            'dnsmasq' => [
                '/var/log/syslog',
            ],
        };
    }
}
