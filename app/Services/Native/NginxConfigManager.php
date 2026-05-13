<?php

declare(strict_types=1);

namespace App\Services\Native;

use RuntimeException;

class NginxConfigManager
{
    public function __construct(
        private readonly FileSystemHelper $fs,
        private readonly SystemService $system,
        private readonly SupraConfigRepository $config,
    ) {}

    // --- Nginx Binary ---

    /**
     * Check if nginx is installed.
     */
    public function isInstalled(): bool
    {
        $output = [];
        exec('which nginx 2>/dev/null', $output);

        return ! empty($output);
    }

    /**
     * Get nginx version string.
     */
    public function version(): ?string
    {
        $output = [];
        exec('nginx -v 2>&1', $output);
        $line = implode("\n", $output);

        if (preg_match('/nginx\/([\d.]+)/', $line, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Get the nginx binary path.
     */
    public function binaryPath(): ?string
    {
        $output = [];
        exec('which nginx 2>/dev/null', $output);

        return $output[0] ?? null;
    }

    // --- Config Test ---

    /**
     * Test nginx configuration syntax.
     *
     * @return array{valid: bool, output: string}
     */
    public function testConfig(): array
    {
        $output = [];
        exec('sudo nginx -t 2>&1', $output, $exitCode);

        return [
            'valid' => $exitCode === 0,
            'output' => implode("\n", $output),
        ];
    }

    // --- Service Control ---

    /**
     * Start nginx.
     */
    public function start(): bool
    {
        return $this->system->start('nginx');
    }

    /**
     * Stop nginx.
     */
    public function stop(): bool
    {
        return $this->system->stop('nginx');
    }

    /**
     * Restart nginx.
     */
    public function restart(): bool
    {
        return $this->system->restart('nginx');
    }

    /**
     * Reload nginx (graceful, no downtime).
     */
    public function reload(): bool
    {
        return $this->system->reload('nginx');
    }

    /**
     * Check if nginx is running.
     */
    public function isRunning(): bool
    {
        return $this->system->isActive('nginx');
    }

    // --- Site Management ---

    /**
     * Get the nginx sites directory managed by Supra.
     */
    public function sitesPath(): string
    {
        return $this->config->nginxPath('sites');
    }

    /**
     * Create a site configuration file.
     *
     * @param  string  $siteName  Site name (e.g., "myapp")
     * @param  array<string, mixed>  $params  Template parameters
     */
    public function createSite(string $siteName, array $params = []): string
    {
        $configPath = $this->getSiteConfigPath($siteName);

        if ($this->fs->exists($configPath)) {
            throw new RuntimeException("Site config already exists: {$siteName}");
        }

        $content = $this->buildSiteConfig($siteName, $params);
        $this->fs->put($configPath, $content);

        return $configPath;
    }

    /**
     * Remove a site configuration file.
     */
    public function removeSite(string $siteName): bool
    {
        $configPath = $this->getSiteConfigPath($siteName);

        if (! $this->fs->exists($configPath)) {
            return false;
        }

        $this->fs->removeFile($configPath);

        return true;
    }

    /**
     * Check if a site config exists.
     */
    public function siteExists(string $siteName): bool
    {
        return $this->fs->exists($this->getSiteConfigPath($siteName));
    }

    /**
     * Get a site's config content.
     */
    public function getSiteConfig(string $siteName): ?string
    {
        $path = $this->getSiteConfigPath($siteName);

        if (! $this->fs->exists($path)) {
            return null;
        }

        return $this->fs->get($path);
    }

    /**
     * Update a site's config content.
     */
    public function updateSiteConfig(string $siteName, string $content): void
    {
        $path = $this->getSiteConfigPath($siteName);

        if (! $this->fs->exists($path)) {
            throw new RuntimeException("Site config does not exist: {$siteName}");
        }

        $this->fs->put($path, $content);
    }

    /**
     * List all site configs.
     *
     * @return array<int, string>
     */
    public function listSites(): array
    {
        $sites = [];
        $files = $this->fs->listFiles($this->sitesPath(), 'conf');

        foreach ($files as $file) {
            $sites[] = basename($file, '.conf');
        }

        return $sites;
    }

    // --- Certificate Management ---

    /**
     * Get the certificates directory.
     */
    public function certificatesPath(): string
    {
        return $this->config->certificatesPath();
    }

    /**
     * Check if a certificate exists for a domain.
     */
    public function certificateExists(string $domain): bool
    {
        return $this->fs->exists($this->certificatesPath()."/{$domain}.crt")
            && $this->fs->exists($this->certificatesPath()."/{$domain}.key");
    }

    /**
     * Generate a self-signed certificate for local development.
     */
    public function generateSelfSignedCert(string $domain): array
    {
        $certDir = $this->certificatesPath();
        $this->fs->ensureDir($certDir);

        $certPath = "{$certDir}/{$domain}.crt";
        $keyPath = "{$certDir}/{$domain}.key";

        if ($this->fs->exists($certPath) && $this->fs->exists($keyPath)) {
            return ['cert' => $certPath, 'key' => $keyPath, 'created' => false];
        }

        $command = sprintf(
            'sudo openssl req -x509 -nodes -days 365 -newkey rsa:2048 '.
            '-keyout %s -out %s -subj "/CN=%s" 2>&1',
            escapeshellarg($keyPath),
            escapeshellarg($certPath),
            escapeshellarg($domain)
        );

        exec($command, $output, $exitCode);

        if ($exitCode !== 0) {
            throw new RuntimeException(
                'Failed to generate certificate: '.implode("\n", $output)
            );
        }

        return ['cert' => $certPath, 'key' => $keyPath, 'created' => true];
    }

    // --- Nginx Include Path ---

    /**
     * Get the main nginx include path for Supra sites.
     * This is the line that should be in nginx's http block.
     */
    public function includeDirective(): string
    {
        return "include {$this->sitesPath()}/*.conf;";
    }

    /**
     * Check if Supra's include is already in nginx's main config.
     */
    public function isIncludeRegistered(): bool
    {
        $nginxConf = '/etc/nginx/nginx.conf';

        if (! $this->fs->exists($nginxConf)) {
            return false;
        }

        $content = $this->fs->get($nginxConf);

        return str_contains($content, $this->sitesPath());
    }

    /**
     * Register Supra's site directory in nginx's main config.
     * Adds an include directive in the http block.
     */
    public function registerInclude(): bool
    {
        $nginxConf = '/etc/nginx/nginx.conf';

        if (! $this->fs->exists($nginxConf)) {
            throw new RuntimeException('Nginx config not found: '.$nginxConf);
        }

        if ($this->isIncludeRegistered()) {
            return true;
        }

        $content = $this->fs->get($nginxConf);
        $include = '    '.$this->includeDirective();

        // Insert include before the closing } of http block
        $content = preg_replace(
            '/(http\s*\{)/',
            "$1\n{$include}",
            $content,
            1
        );

        if ($content === null) {
            throw new RuntimeException('Failed to patch nginx config');
        }

        // Write via sudo
        $tmpFile = tempnam(sys_get_temp_dir(), 'nginx_');

        if ($tmpFile === false) {
            throw new RuntimeException('Failed to create temporary file for nginx config patch');
        }

        file_put_contents($tmpFile, $content);

        exec("sudo cp {$tmpFile} {$nginxConf} 2>&1", $output, $exitCode);
        unlink($tmpFile);

        if ($exitCode !== 0) {
            throw new RuntimeException('Failed to update nginx config: '.implode("\n", $output));
        }

        return true;
    }

    // --- Helpers ---

    /**
     * Get the full path for a site's config file.
     */
    public function getSiteConfigPath(string $siteName): string
    {
        return $this->sitesPath()."/{$siteName}.conf";
    }

    /**
     * Build a basic nginx site config from parameters.
     *
     * @param  array<string, mixed>  $params
     */
    private function buildSiteConfig(string $siteName, array $params): string
    {
        $domain = $params['domain'] ?? $this->config->parseDomain($siteName);
        $port = $params['port'] ?? $this->config->getPort();
        $root = $params['root'] ?? $this->config->sitesPath()."/{$siteName}";
        $https = $params['https'] ?? false;
        $httpsPort = $params['https_port'] ?? $this->config->getHttpsPort();
        $phpVersion = $params['php_version'] ?? $this->config->getPhpVersion() ?? '8.3';
        $index = $params['index'] ?? ['index.html', 'index.php'];

        $config = '';

        $logPath = $this->config->logPath();

        // HTTP block
        $config .= "server {\n";
        $config .= "    listen {$port};\n";
        $config .= "    server_name {$domain};\n\n";

        if ($https) {
            // Redirect HTTP → HTTPS
            $config .= "    return 301 https://\$host\$request_uri;\n";
        } else {
            $config .= "    root {$root};\n";
            $config .= '    index '.implode(' ', $index).";\n\n";

            // Logging
            $config .= "    access_log {$logPath}/{$siteName}-access.log;\n";
            $config .= "    error_log {$logPath}/{$siteName}-error.log;\n\n";

            // Location blocks
            $config .= "    location / {\n";
            $config .= "        try_files \$uri \$uri/ /index.php?\$query_string;\n";
            $config .= "    }\n\n";

            // PHP
            $config .= "    location ~ \\.php\$ {\n";
            $config .= "        fastcgi_pass unix:/run/php/php{$phpVersion}-fpm.sock;\n";
            $config .= "        fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name;\n";
            $config .= "        include fastcgi_params;\n";
            $config .= "    }\n\n";

            // Static files
            $config .= "    location ~ /\\.ht {\n";
            $config .= "        deny all;\n";
            $config .= "    }\n";
        }

        $config .= "}\n";

        // HTTPS block — serves actual content
        if ($https) {
            $certPath = $this->certificatesPath()."/{$domain}.crt";
            $keyPath = $this->certificatesPath()."/{$domain}.key";

            $config .= "\nserver {\n";
            $config .= "    listen {$httpsPort} ssl;\n";
            $config .= "    server_name {$domain};\n\n";
            $config .= "    ssl_certificate {$certPath};\n";
            $config .= "    ssl_certificate_key {$keyPath};\n\n";
            $config .= "    root {$root};\n";
            $config .= '    index '.implode(' ', $index).";\n\n";

            // Logging
            $config .= "    access_log {$logPath}/{$siteName}-access.log;\n";
            $config .= "    error_log {$logPath}/{$siteName}-error.log;\n\n";

            // Location blocks
            $config .= "    location / {\n";
            $config .= "        try_files \$uri \$uri/ /index.php?\$query_string;\n";
            $config .= "    }\n\n";

            // PHP
            $config .= "    location ~ \\.php\$ {\n";
            $config .= "        fastcgi_pass unix:/run/php/php{$phpVersion}-fpm.sock;\n";
            $config .= "        fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name;\n";
            $config .= "        include fastcgi_params;\n";
            $config .= "    }\n\n";

            // Static files
            $config .= "    location ~ /\\.ht {\n";
            $config .= "        deny all;\n";
            $config .= "    }\n";
            $config .= "}\n";
        }

        return $config;
    }
}
