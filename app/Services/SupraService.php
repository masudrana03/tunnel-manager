<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\SupraServiceInterface;
use App\Services\Native\ServerService;
use App\Services\Native\SupraConfigRepository;

final class SupraService implements SupraServiceInterface
{
    public function __construct(
        private readonly ServerService $server,
        private readonly SupraConfigRepository $config,
    ) {}

    public function isInstalled(): bool
    {
        return $this->config->exists();
    }

    public function getVersion(): string
    {
        return 'native';
    }

    public function domain(): string
    {
        return $this->config->getDomain();
    }

    public function startDaemons(): void
    {
        $this->server->start();
    }

    public function stopDaemons(): void
    {
        $this->server->stop();
    }

    public function restartDaemons(): void
    {
        $this->server->restart();
    }

    public function getServiceStatus(): array
    {
        $status = $this->server->status();

        $services = [];
        foreach ($status['services'] as $name => $info) {
            $services[$name] = [
                'service' => $name,
                'status' => $info['running'] ? 'running' : 'stopped',
                'enabled' => $info['enabled'],
            ];
        }

        return $services;
    }

    public function getLogs(string $service): string
    {
        $logs = $this->server->getLogs($service);

        return $logs['log'];
    }

    public function runDiagnostics(): array
    {
        $diagnostics = $this->server->runDiagnostics();

        $checks = [];
        foreach ($diagnostics['checks'] as $name => $check) {
            $checks[$name] = [
                'name' => $name,
                'status' => $check['status'],
                'message' => $check['message'],
            ];
        }

        return $checks;
    }

    public function setDomain(string $tld): void
    {
        $this->config->setDomain($tld);
    }

    public function setPort(int $port): void
    {
        $this->config->setPort($port);
    }

    public function getConfig(): array
    {
        return [
            'domain' => $this->config->getDomain(),
            'port' => $this->config->getPort(),
            'path' => $this->config->configPath(),
        ];
    }

    public function which(): string
    {
        return 'native';
    }

    public function whichPhp(): string
    {
        $phpVersion = $this->config->getPhpVersion() ?? '8.3';

        return "php{$phpVersion}";
    }

    public function getDriverInfo(): array
    {
        return [
            'driver' => 'native',
            'php' => $this->whichPhp(),
            'phpVersion' => $this->config->getPhpVersion() ?? '8.3',
            'nginxVersion' => 'native',
        ];
    }

    public function update(): void
    {
    }

    public function isLatest(): bool
    {
        return true;
    }

    public function getLatestVersion(): ?string
    {
        return 'native';
    }
}
