<?php

declare(strict_types=1);

namespace App\Services\Native;

use RuntimeException;

class DnsMasqService
{
    /**
     * Dnsmasq config file path (system).
     */
    private const DNSMASQ_CONF = '/etc/dnsmasq.d/supra';

    /**
     * NetworkManager config path (for DNS override).
     */
    private const NM_CONF = '/etc/NetworkManager/dnsmasq.d/supra';

    public function __construct(
        private readonly SupraConfigRepository $config,
        private readonly FileSystemHelper $fs,
        private readonly SystemService $system,
    ) {}

    /**
     * Install dnsmasq configuration for the given domain.
     * Resolves *.domain → 127.0.0.1.
     */
    public function install(string $domain): array
    {
        $configContent = $this->buildConfig($domain);

        // Write dnsmasq config
        $this->writeSystemFile(self::DNSMASQ_CONF, $configContent);

        // Also write for NetworkManager if NM is active
        if ($this->isNetworkManagerActive()) {
            $nmDir = dirname(self::NM_CONF);
            exec("sudo mkdir -p {$nmDir} 2>/dev/null");
            $this->writeSystemFile(self::NM_CONF, $configContent);
        }

        // Restart dnsmasq
        $this->system->restart('dnsmasq');

        return [
            'installed' => true,
            'domain' => $domain,
            'config_path' => self::DNSMASQ_CONF,
        ];
    }

    /**
     * Update the domain — rewrite config with new TLD.
     */
    public function updateDomain(string $newDomain): array
    {
        $oldDomain = $this->config->getDomain();

        // Remove old config
        $this->removeConfigFiles();

        // Install new
        $result = $this->install($newDomain);

        return [
            'updated' => true,
            'old_domain' => $oldDomain,
            'new_domain' => $newDomain,
            'config_path' => $result['config_path'],
        ];
    }

    /**
     * Uninstall dnsmasq configuration.
     */
    public function uninstall(): array
    {
        $this->removeConfigFiles();
        $this->system->restart('dnsmasq');

        return [
            'uninstalled' => true,
            'removed' => [
                self::DNSMASQ_CONF,
                self::NM_CONF,
            ],
        ];
    }

    /**
     * Check if dnsmasq is configured for our domain.
     */
    public function isConfigured(): bool
    {
        return file_exists(self::DNSMASQ_CONF);
    }

    /**
     * Get the currently configured domain from dnsmasq config.
     */
    public function getConfiguredDomain(): ?string
    {
        if (! file_exists(self::DNSMASQ_CONF)) {
            return null;
        }

        $content = file_get_contents(self::DNSMASQ_CONF);

        if ($content === false) {
            return null;
        }

        if (preg_match('/address=\/\.\*?\.([^\/]+)\/127\.0\.0\.1/', $content, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Restart dnsmasq service.
     */
    public function restart(): bool
    {
        return $this->system->restart('dnsmasq');
    }

    // --- Helpers ---

    /**
     * Build dnsmasq config content.
     */
    private function buildConfig(string $domain): string
    {
        return "# Supra Tunnel Manager - Local DNS\n"
            ."address=/.{$domain}/127.0.0.1\n"
            ."listen-address=127.0.0.1\n"
            ."port=53\n"
            ."\n"
            ."# Fallback DNS - forward non-local queries\n"
            ."server=8.8.8.8\n"
            ."server=8.8.4.4\n";
    }

    /**
     * Write a file with sudo permissions.
     */
    private function writeSystemFile(string $path, string $content): void
    {
        $tmpFile = sys_get_temp_dir().'/supra-dnsmasq-'.uniqid();
        file_put_contents($tmpFile, $content);

        try {
            exec("sudo cp {$tmpFile} {$path} 2>&1", $output, $exitCode);

            if ($exitCode !== 0) {
                throw new RuntimeException(
                    "Failed to write dnsmasq config to {$path}: ".implode("\n", $output)
                );
            }
        } finally {
            if (file_exists($tmpFile)) {
                unlink($tmpFile);
            }
        }
    }

    /**
     * Remove all config files.
     */
    private function removeConfigFiles(): void
    {
        foreach ([self::DNSMASQ_CONF, self::NM_CONF] as $path) {
            if (file_exists($path)) {
                exec("sudo rm -f {$path} 2>&1");
            }
        }
    }

    /**
     * Check if NetworkManager is active on this system.
     */
    private function isNetworkManagerActive(): bool
    {
        return $this->system->isActive('NetworkManager');
    }
}
