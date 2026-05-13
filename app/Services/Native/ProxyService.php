<?php

declare(strict_types=1);

namespace App\Services\Native;

use RuntimeException;

class ProxyService
{
    public function __construct(
        private readonly SupraConfigRepository $config,
        private readonly FileSystemHelper $fs,
        private readonly NginxConfigManager $nginx,
        private readonly SystemService $system,
    ) {}

    public function listProxies(): array
    {
        $proxiesDir = $this->config->nginxPath('proxies');

        if (! $this->fs->isDir($proxiesDir)) {
            return [];
        }

        $files = $this->fs->listFiles($proxiesDir, 'conf');
        $proxies = [];

        foreach ($files as $file) {
            $name = basename($file, '.conf');
            $content = $this->fs->get($file);

            $url = $this->extractProxyUrl($content);
            if ($url !== null) {
                $proxies[] = [
                    'name' => $name,
                    'url' => $url,
                    'secured' => $this->isProxySecured($name),
                ];
            }
        }

        return $proxies;
    }

    public function proxy(string $name, string $url): void
    {
        $proxiesDir = $this->config->nginxPath('proxies');
        $this->fs->ensureDir($proxiesDir);

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new RuntimeException("Invalid proxy URL: {$url}");
        }

        $configPath = $proxiesDir."/{$name}.conf";

        if ($this->fs->exists($configPath)) {
            throw new RuntimeException("Proxy already exists: {$name}");
        }

        $config = $this->buildProxyConfig($name, $url);
        $this->fs->put($configPath, $config);

        $test = $this->nginx->testConfig();
        if (! $test['valid']) {
            $this->fs->removeFile($configPath);
            throw new RuntimeException("Nginx config test failed: {$test['output']}");
        }

        $this->nginx->reload();
    }

    public function unproxy(string $name): void
    {
        $configPath = $this->config->nginxPath("proxies/{$name}.conf");

        if (! $this->fs->exists($configPath)) {
            throw new RuntimeException("Proxy does not exist: {$name}");
        }

        $this->fs->removeFile($configPath);
        $this->nginx->reload();
    }

    private function extractProxyUrl(string $config): ?string
    {
        if (preg_match('/proxy_pass\s+(http[^;]+);/', $config, $matches)) {
            return trim($matches[1]);
        }

        return null;
    }

    private function isProxySecured(string $name): bool
    {
        $domain = $this->config->parseDomain($name);

        return $this->nginx->certificateExists($domain);
    }

    private function buildProxyConfig(string $name, string $url): string
    {
        $domain = $this->config->parseDomain($name);
        $port = $this->config->getPort();
        $httpsPort = $this->config->getHttpsPort();
        $logPath = $this->config->logPath();

        $config = "server {\n";
        $config .= "    listen {$port};\n";
        $config .= "    server_name {$domain};\n\n";

        $config .= "    access_log {$logPath}/{$name}-access.log;\n";
        $config .= "    error_log {$logPath}/{$name}-error.log;\n\n";

        $config .= "    location / {\n";
        $config .= "        proxy_pass {$url};\n";
        $config .= "        proxy_http_version 1.1;\n";
        $config .= "        proxy_set_header Host \$host;\n";
        $config .= "        proxy_set_header X-Real-IP \$remote_addr;\n";
        $config .= "        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;\n";
        $config .= "        proxy_set_header X-Forwarded-Proto \$scheme;\n";
        $config .= "        proxy_set_header Connection \"\";\n";
        $config .= "        proxy_buffering off;\n";
        $config .= "    }\n";

        $config .= "}\n";

        $certPath = $this->config->certificatesPath()."/{$domain}.crt";
        $keyPath = $this->config->certificatesPath()."/{$domain}.key";

        if ($this->fs->exists($certPath) && $this->fs->exists($keyPath)) {
            $config .= "\nserver {\n";
            $config .= "    listen {$httpsPort} ssl;\n";
            $config .= "    server_name {$domain};\n\n";
            $config .= "    ssl_certificate {$certPath};\n";
            $config .= "    ssl_certificate_key {$keyPath};\n\n";
            $config .= "    access_log {$logPath}/{$name}-access.log;\n";
            $config .= "    error_log {$logPath}/{$name}-error.log;\n\n";
            $config .= "    location / {\n";
            $config .= "        proxy_pass {$url};\n";
            $config .= "        proxy_http_version 1.1;\n";
            $config .= "        proxy_set_header Host \$host;\n";
            $config .= "        proxy_set_header X-Real-IP \$remote_addr;\n";
            $config .= "        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;\n";
            $config .= "        proxy_set_header X-Forwarded-Proto \$scheme;\n";
            $config .= "        proxy_set_header Connection \"\";\n";
            $config .= "        proxy_buffering off;\n";
            $config .= "    }\n";
            $config .= "}\n";
        }

        return $config;
    }
}
