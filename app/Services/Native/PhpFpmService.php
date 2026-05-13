<?php

declare(strict_types=1);

namespace App\Services\Native;

use RuntimeException;

class PhpFpmService
{
    /**
     * FPM config directory (system).
     */
    private const FPM_CONF_DIR = '/etc/php';

    /**
     * Supra's custom FPM pool config name.
     */
    private const POOL_CONF_NAME = 'supra-pool.conf';

    public function __construct(
        private readonly SupraConfigRepository $config,
        private readonly FileSystemHelper $fs,
        private readonly SystemService $system,
    ) {}

    /**
     * Install FPM pool configuration for a specific PHP version.
     */
    public function install(string $version): array
    {
        $serviceName = $this->serviceName($version);

        if (! $this->system->unitExists($serviceName)) {
            throw new RuntimeException(
                "PHP {$version} FPM is not installed. Install it first: sudo apt install php{$version}-fpm"
            );
        }

        // Write pool config
        $this->writePoolConfig($version);

        // Enable and start the service
        $this->system->enable($serviceName);
        $this->system->restart($serviceName);

        // Create socket symlink if needed
        $this->ensureSocketLink($version);

        return [
            'installed' => true,
            'version' => $version,
            'service' => $serviceName,
        ];
    }

    /**
     * Switch to a different PHP version.
     * Updates config, nginx, and restarts all relevant services.
     */
    public function switchVersion(string $newVersion): array
    {
        $oldVersion = $this->config->getPhpVersion() ?? '8.3';
        $newService = $this->serviceName($newVersion);

        if (! $this->system->unitExists($newService)) {
            throw new RuntimeException(
                "PHP {$newVersion} FPM is not installed. Install it first: sudo apt install php{$newVersion}-fpm"
            );
        }

        // Write pool config for new version
        $this->writePoolConfig($newVersion);

        // Update global config
        $this->config->setPhpVersion($newVersion);

        // Stop old FPM if different
        if ($oldVersion !== $newVersion) {
            $oldService = $this->serviceName($oldVersion);
            if ($this->system->unitExists($oldService)) {
                $this->system->stop($oldService);
            }
        }

        // Enable and start new FPM
        $this->system->enable($newService);
        $this->system->restart($newService);

        // Ensure socket
        $this->ensureSocketLink($newVersion);

        // Reload nginx to pick up new socket
        $this->system->reload('nginx');

        return [
            'switched' => true,
            'old_version' => $oldVersion,
            'new_version' => $newVersion,
            'service' => $newService,
        ];
    }

    /**
     * Restart FPM for a specific version.
     */
    public function restart(string $version): bool
    {
        return $this->system->restart($this->serviceName($version));
    }

    /**
     * Stop FPM for a specific version.
     */
    public function stop(string $version): bool
    {
        return $this->system->stop($this->serviceName($version));
    }

    /**
     * Get the socket file name for a PHP version.
     * Follows valet convention: valetXY.sock
     */
    public function socketFileName(string $version): string
    {
        $clean = str_replace('.', '', $version);

        return "valet{$clean}.sock";
    }

    /**
     * Get the full socket path for a PHP version.
     */
    public function socketPath(string $version): string
    {
        return '/run/php/'.$this->socketFileName($version);
    }

    /**
     * Get the FPM service name for a PHP version.
     */
    public function serviceName(string $version): string
    {
        return "php{$version}-fpm";
    }

    /**
     * Get all installed PHP-FPM versions on the system.
     *
     * @return string[]
     */
    public function getInstalledVersions(): array
    {
        $versions = [];
        exec('ls /etc/php/ 2>/dev/null', $output, $exitCode);

        if ($exitCode !== 0) {
            return [];
        }

        foreach ($output as $dir) {
            if (preg_match('/^\d+\.\d+$/', $dir) && is_dir("/etc/php/{$dir}/fpm")) {
                $versions[] = $dir;
            }
        }

        // Sort version descending
        usort($versions, 'version_compare');
        $versions = array_reverse($versions);

        return $versions;
    }

    /**
     * Check if a PHP version's FPM is running.
     */
    public function isRunning(string $version): bool
    {
        return $this->system->isActive($this->serviceName($version));
    }

    /**
     * Get the pool config path for a PHP version.
     */
    public function poolConfigPath(string $version): string
    {
        return "/etc/php/{$version}/fpm/pool.d/".self::POOL_CONF_NAME;
    }

    /**
     * Remove the pool config for a PHP version.
     */
    public function removePoolConfig(string $version): bool
    {
        $path = $this->poolConfigPath($version);

        if (! file_exists($path)) {
            return false;
        }

        exec("sudo rm -f {$path} 2>&1", $output, $exitCode);

        return $exitCode === 0;
    }

    // --- Helpers ---

    /**
     * Write FPM pool configuration for a PHP version.
     */
    private function writePoolConfig(string $version): void
    {
        $socket = $this->socketPath($version);
        $user = $this->fs->currentUser();

        $poolConfig = "[supra]\n"
            ."user = {$user}\n"
            ."group = {$user}\n"
            ."listen = {$socket}\n"
            ."listen.owner = www-data\n"
            ."listen.group = www-data\n"
            ."pm = dynamic\n"
            ."pm.max_children = 5\n"
            ."pm.start_servers = 2\n"
            ."pm.min_spare_servers = 1\n"
            ."pm.max_spare_servers = 3\n"
            ."pm.max_requests = 500\n"
            ."clear_env = no\n";

        $tmpFile = sys_get_temp_dir().'/supra-fpm-'.uniqid().'.conf';
        file_put_contents($tmpFile, $poolConfig);

        $targetPath = $this->poolConfigPath($version);
        exec("sudo cp {$tmpFile} {$targetPath} 2>&1", $output, $exitCode);
        unlink($tmpFile);

        if ($exitCode !== 0) {
            throw new RuntimeException(
                'Failed to write FPM pool config: '.implode("\n", $output)
            );
        }
    }

    /**
     * Ensure the socket symlink exists in the config directory.
     */
    private function ensureSocketLink(string $version): void
    {
        $socketPath = $this->socketPath($version);
        $linkPath = $this->config->configDir().'/'.$this->socketFileName($version);

        // Only create link if socket exists
        if (file_exists($socketPath)) {
            if (is_link($linkPath)) {
                unlink($linkPath);
            }
            symlink($socketPath, $linkPath);
        }
    }
}
