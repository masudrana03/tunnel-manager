<?php

declare(strict_types=1);

namespace App\Services\Native;

class SystemService
{
    /**
     * Start a systemd service.
     */
    public function start(string $service): bool
    {
        return $this->run('systemctl start '.escapeshellarg($service));
    }

    /**
     * Stop a systemd service.
     */
    public function stop(string $service): bool
    {
        return $this->run('systemctl stop '.escapeshellarg($service));
    }

    /**
     * Restart a systemd service.
     */
    public function restart(string $service): bool
    {
        return $this->run('systemctl restart '.escapeshellarg($service));
    }

    /**
     * Reload a systemd service (without restart).
     */
    public function reload(string $service): bool
    {
        return $this->run('systemctl reload '.escapeshellarg($service));
    }

    /**
     * Enable a service to start on boot.
     */
    public function enable(string $service): bool
    {
        return $this->run('systemctl enable '.escapeshellarg($service));
    }

    /**
     * Disable a service from starting on boot.
     */
    public function disable(string $service): bool
    {
        return $this->run('systemctl disable '.escapeshellarg($service));
    }

    /**
     * Check if a service is currently active (running).
     */
    public function isActive(string $service): bool
    {
        $output = $this->runOutput('systemctl is-active '.escapeshellarg($service));

        return trim($output) === 'active';
    }

    /**
     * Check if a service is enabled (starts on boot).
     */
    public function isEnabled(string $service): bool
    {
        $output = $this->runOutput('systemctl is-enabled '.escapeshellarg($service));

        return trim($output) === 'enabled';
    }

    /**
     * Get the status of a service.
     *
     * @return array{active: bool, enabled: bool, status_text: string}
     */
    public function status(string $service): array
    {
        $active = $this->isActive($service);
        $enabled = $this->isEnabled($service);
        $statusText = $this->runOutput('systemctl status '.escapeshellarg($service).' --no-pager -l 2>/dev/null');

        return [
            'active' => $active,
            'enabled' => $enabled,
            'status_text' => trim($statusText),
        ];
    }

    /**
     * Get the PID of a service's main process.
     */
    public function getPid(string $service): ?int
    {
        $output = $this->runOutput('systemctl show '.escapeshellarg($service).' --property=MainPID --value 2>/dev/null');
        $pid = (int) trim($output);

        return $pid > 0 ? $pid : null;
    }

    /**
     * Get the memory usage of a service in bytes.
     */
    public function getMemoryUsage(string $service): ?int
    {
        $output = $this->runOutput('systemctl show '.escapeshellarg($service).' --property=MemoryCurrent --value 2>/dev/null');
        $memory = (int) trim($output);

        return $memory > 0 ? $memory : null;
    }

    /**
     * Reload systemd daemon (after creating/editing unit files).
     */
    public function daemonReload(): bool
    {
        return $this->run('systemctl daemon-reload');
    }

    /**
     * Check if systemctl is available on this system.
     */
    public function isAvailable(): bool
    {
        $output = $this->runOutput('which systemctl 2>/dev/null');

        return ! empty(trim($output));
    }

    /**
     * List all running services.
     *
     * @return array<int, string>
     */
    public function listRunning(): array
    {
        $output = $this->runOutput('systemctl list-units --type=service --state=running --no-legend --no-pager 2>/dev/null');

        $services = [];
        foreach (explode("\n", trim($output)) as $line) {
            $parts = preg_split('/\s+/', trim($line));
            if (isset($parts[0]) && str_ends_with($parts[0], '.service')) {
                $services[] = $parts[0];
            }
        }

        return $services;
    }

    /**
     * Check if a service unit file exists.
     */
    public function unitExists(string $service): bool
    {
        exec('sudo systemctl list-unit-files '.escapeshellarg($service).' --no-pager 2>/dev/null', $output, $exitCode);

        return $exitCode === 0;
    }

    /**
     * Get the executable path of a service.
     */
    public function getExecutable(string $service): ?string
    {
        $output = $this->runOutput('systemctl show '.escapeshellarg($service).' --property=ExecStart --value 2>/dev/null');
        $output = trim($output);

        if (empty($output)) {
            return null;
        }

        // ExecStart might return something like: /usr/bin/nginx -g daemon on;
        // We just want the binary path
        $parts = explode(' ', $output);

        return $parts[0] ?? null;
    }

    /**
     * Run a shell command and return success/failure.
     */
    private function run(string $command): bool
    {
        exec("sudo {$command} 2>&1", $output, $exitCode);

        return $exitCode === 0;
    }

    /**
     * Run a shell command and return its output.
     */
    private function runOutput(string $command): string
    {
        exec("sudo {$command} 2>&1", $output, $exitCode);

        return implode("\n", $output);
    }
}
