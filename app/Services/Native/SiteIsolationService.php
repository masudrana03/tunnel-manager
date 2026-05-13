<?php

declare(strict_types=1);

namespace App\Services\Native;

use RuntimeException;

class SiteIsolationService
{
    public function __construct(
        private readonly SupraConfigRepository $config,
        private readonly FileSystemHelper $fs,
        private readonly NginxConfigManager $nginx,
        private readonly SystemService $system,
    ) {}

    /**
     * Isolate a site to a specific PHP version.
     * Writes nginx config pointing to the specific PHP-FPM socket.
     */
    public function isolate(string $site, string $phpVersion): array
    {
        $siteName = $this->resolveSiteName($site);
        $domain = $this->config->parseDomain($site);
        $socket = $this->fpmSocketPath($phpVersion);

        // Verify the PHP-FPM service exists
        $serviceName = "php{$phpVersion}-fpm";
        if (! $this->system->unitExists($serviceName)) {
            throw new RuntimeException(
                "PHP {$phpVersion} FPM is not installed. Install it first: sudo apt install php{$phpVersion}-fpm"
            );
        }

        // Ensure PHP-FPM service is running
        if (! $this->system->isActive($serviceName)) {
            $this->system->start($serviceName);
        }

        // Write isolated nginx config
        $this->writeIsolatedConfig($siteName, $domain, $phpVersion, $socket);

        // Record isolation in config
        $this->recordIsolation($siteName, $phpVersion);

        return [
            'isolated' => true,
            'site' => $siteName,
            'php_version' => $phpVersion,
            'socket' => $socket,
        ];
    }

    /**
     * Remove site isolation — revert to global PHP version.
     */
    public function unisolate(string $site): array
    {
        $siteName = $this->resolveSiteName($site);
        $domain = $this->config->parseDomain($site);
        $globalPhpVersion = $this->config->getPhpVersion() ?? '8.3';
        $socket = $this->fpmSocketPath($globalPhpVersion);

        // Revert nginx config to global PHP version
        $this->writeUnisolatedConfig($siteName, $domain, $globalPhpVersion, $socket);

        // Remove isolation record
        $this->removeIsolationRecord($siteName);

        return [
            'unisolated' => true,
            'site' => $siteName,
            'reverted_to' => $globalPhpVersion,
        ];
    }

    /**
     * Get the isolated PHP version for a site.
     * Returns null if not isolated.
     */
    public function getIsolatedVersion(string $site): ?string
    {
        $siteName = $this->resolveSiteName($site);
        $isolations = $this->getIsolations();

        return $isolations[$siteName] ?? null;
    }

    /**
     * Check if a site is isolated.
     */
    public function isIsolated(string $site): bool
    {
        return $this->getIsolatedVersion($site) !== null;
    }

    /**
     * Get all isolated sites with their PHP versions.
     *
     * @return array<string, string> [site => php_version]
     */
    public function getAllIsolated(): array
    {
        return $this->getIsolations();
    }

    /**
     * Get the effective PHP version for a site (isolated or global).
     */
    public function getEffectivePhpVersion(string $site): string
    {
        return $this->getIsolatedVersion($site)
            ?? $this->config->getPhpVersion()
            ?? '8.3';
    }

    /**
     * Get the FPM socket path for a PHP version.
     */
    public function fpmSocketPath(string $phpVersion): string
    {
        // Supra uses valet-style socket naming for compatibility
        $cleanVersion = str_replace('.', '', $phpVersion);

        return "/run/php/valet{$cleanVersion}.sock";
    }

    // --- Private Helpers ---

    /**
     * Resolve site name — strip domain TLD if present.
     */
    private function resolveSiteName(string $site): string
    {
        $domain = '.'.$this->config->getDomain();

        if (str_ends_with($site, $domain)) {
            return mb_substr($site, 0, -mb_strlen($domain));
        }

        return $site;
    }

    /**
     * Write nginx config for an isolated site.
     */
    private function writeIsolatedConfig(
        string $siteName,
        string $domain,
        string $phpVersion,
        string $socket,
    ): void {
        $port = $this->config->getPort();
        $root = $this->getSiteRoot($siteName);
        $logPath = $this->config->logPath();
        $secured = $this->nginx->certificateExists($domain);

        if ($secured) {
            $httpsPort = $this->config->getHttpsPort();
            $certPath = $this->config->certificatesPath()."/{$domain}.crt";
            $keyPath = $this->config->certificatesPath()."/{$domain}.key";

            $config = <<<NGINX
server {
    listen {$port};
    server_name {$domain};
    return 301 https://\$host\$request_uri;
}

server {
    listen {$httpsPort} ssl;
    server_name {$domain};
    root {$root};
    index index.html index.php;

    ssl_certificate {$certPath};
    ssl_certificate_key {$keyPath};
    ssl_protocols TLSv1.2 TLSv1.3;

    access_log {$logPath}/{$siteName}-access.log;
    error_log {$logPath}/{$siteName}-error.log;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \\.php\$ {
        fastcgi_pass unix:{$socket};
        fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\\.ht {
        deny all;
    }
}
NGINX;
        } else {
            $config = <<<NGINX
server {
    listen {$port};
    server_name {$domain};
    root {$root};
    index index.html index.php;

    access_log {$logPath}/{$siteName}-access.log;
    error_log {$logPath}/{$siteName}-error.log;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \\.php\$ {
        fastcgi_pass unix:{$socket};
        fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\\.ht {
        deny all;
    }
}
NGINX;
        }

        $this->nginx->updateSiteConfig($siteName, $config);
    }

    /**
     * Write standard (non-isolated) nginx config.
     */
    private function writeUnisolatedConfig(
        string $siteName,
        string $domain,
        string $phpVersion,
        string $socket,
    ): void {
        // Same as isolated config — the socket path determines which PHP version
        // The difference is we remove the isolation record
        $this->writeIsolatedConfig($siteName, $domain, $phpVersion, $socket);
    }

    /**
     * Record site isolation in config.json.
     */
    private function recordIsolation(string $siteName, string $phpVersion): void
    {
        $isolations = $this->getIsolations();
        $isolations[$siteName] = $phpVersion;
        $this->saveIsolations($isolations);
    }

    /**
     * Remove isolation record for a site.
     */
    private function removeIsolationRecord(string $siteName): void
    {
        $isolations = $this->getIsolations();
        unset($isolations[$siteName]);
        $this->saveIsolations($isolations);
    }

    /**
     * Get all isolation records from config.
     *
     * @return array<string, string>
     */
    private function getIsolations(): array
    {
        return $this->config->get('isolated_sites', []);
    }

    /**
     * Save isolation records to config.
     */
    private function saveIsolations(array $isolations): void
    {
        $this->config->set('isolated_sites', $isolations);
    }

    /**
     * Get the document root for a site.
     */
    private function getSiteRoot(string $siteName): string
    {
        $linkPath = $this->config->sitesPath()."/{$siteName}";

        if (is_link($linkPath)) {
            $target = readlink($linkPath);

            return $target.'/public';
        }

        return $this->config->sitesPath()."/{$siteName}/public";
    }
}
