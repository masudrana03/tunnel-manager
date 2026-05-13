<?php

declare(strict_types=1);

namespace App\Services\Native;

use RuntimeException;

class CertificateService
{
    private const CA_KEY_NAME = 'ca.key';

    private const CA_CERT_NAME = 'ca.crt';

    private const CA_CONFIG_NAME = 'openssl.conf';

    public function __construct(
        private readonly SupraConfigRepository $config,
        private readonly FileSystemHelper $fs,
        private readonly NginxConfigManager $nginx,
    ) {}

    // --- CA (Certificate Authority) ---

    /**
     * Check if the local CA exists.
     */
    public function caExists(): bool
    {
        $certDir = $this->config->certificatesPath();

        return $this->fs->exists("{$certDir}/".self::CA_KEY_NAME)
            && $this->fs->exists("{$certDir}/".self::CA_CERT_NAME);
    }

    /**
     * Create the local Certificate Authority.
     * Generates CA key + self-signed CA cert + trust it in system.
     */
    public function createCA(): array
    {
        if ($this->caExists()) {
            return ['created' => false, 'message' => 'CA already exists'];
        }

        $certDir = $this->config->certificatesPath();
        $this->fs->ensureDir($certDir);

        $caKey = "{$certDir}/".self::CA_KEY_NAME;
        $caCert = "{$certDir}/".self::CA_CERT_NAME;

        // Generate CA private key
        exec(
            sprintf(
                'sudo openssl genrsa -out %s 2048 2>&1',
                escapeshellarg($caKey)
            ),
            $output,
            $exitCode
        );

        if ($exitCode !== 0) {
            throw new RuntimeException('Failed to generate CA key: '.implode("\n", $output));
        }

        // Generate self-signed CA certificate (10 years)
        exec(
            sprintf(
                'sudo openssl req -new -x509 -days 3650 -key %s -out %s -subj "/CN=TunnelManager Local CA/O=TunnelManager" 2>&1',
                escapeshellarg($caKey),
                escapeshellarg($caCert)
            ),
            $output,
            $exitCode
        );

        if ($exitCode !== 0) {
            throw new RuntimeException('Failed to generate CA cert: '.implode("\n", $output));
        }

        // Trust the CA in system store
        $this->trustCA($caCert);

        return ['created' => true, 'message' => 'CA created and trusted'];
    }

    /**
     * Trust the CA certificate in the system trust store.
     */
    public function trustCA(string $caCertPath): bool
    {
        if (! $this->fs->exists($caCertPath)) {
            return false;
        }

        // Copy to system CA store and update
        $systemPath = '/usr/local/share/ca-certificates/tunnel-manager-local.crt';

        exec('sudo cp '.escapeshellarg($caCertPath).' '.escapeshellarg($systemPath).' 2>&1', $output, $exitCode);

        if ($exitCode !== 0) {
            return false;
        }

        exec('sudo update-ca-certificates 2>&1', $output, $exitCode);

        return $exitCode === 0;
    }

    /**
     * Remove CA from system trust store.
     */
    public function untrustCA(): bool
    {
        $systemPath = '/usr/local/share/ca-certificates/tunnel-manager-local.crt';

        if (! file_exists($systemPath)) {
            return true;
        }

        exec('sudo rm -f '.escapeshellarg($systemPath).' 2>&1', $output, $exitCode);

        if ($exitCode !== 0) {
            return false;
        }

        exec('sudo update-ca-certificates --fresh 2>&1', $output, $exitCode);

        return $exitCode === 0;
    }

    // --- Site Certificates ---

    /**
     * Check if a site has an SSL certificate.
     */
    public function isSecured(string $site): bool
    {
        $domain = $this->config->parseDomain($site);

        return $this->fs->exists($this->certPath($domain, 'crt'))
            && $this->fs->exists($this->certPath($domain, 'key'));
    }

    /**
     * Secure a site — generate certificate and write nginx secure config.
     */
    public function secureSite(string $site): array
    {
        $domain = $this->config->parseDomain($site);

        if ($this->isSecured($domain)) {
            return ['secured' => false, 'message' => 'Site is already secured'];
        }

        // Ensure CA exists
        if (! $this->caExists()) {
            $this->createCA();
        }

        $certDir = $this->config->certificatesPath();
        $this->fs->ensureDir($certDir);

        // Create openssl config for this site
        $opensslConf = $this->buildOpenSSLConfig($domain);
        $confPath = "{$certDir}/{$domain}.conf";
        $this->fs->put($confPath, $opensslConf);

        $caKey = "{$certDir}/".self::CA_KEY_NAME;
        $caCert = "{$certDir}/".self::CA_CERT_NAME;
        $siteKey = $this->certPath($domain, 'key');
        $siteCsr = $this->certPath($domain, 'csr');
        $siteCert = $this->certPath($domain, 'crt');

        // Generate site private key
        exec(
            sprintf('sudo openssl genrsa -out %s 2048 2>&1', escapeshellarg($siteKey)),
            $output,
            $exitCode
        );
        if ($exitCode !== 0) {
            throw new RuntimeException('Failed to generate site key: '.implode("\n", $output));
        }

        // Generate CSR
        exec(
            sprintf(
                'sudo openssl req -new -key %s -out %s -config %s 2>&1',
                escapeshellarg($siteKey),
                escapeshellarg($siteCsr),
                escapeshellarg($confPath)
            ),
            $output,
            $exitCode
        );
        if ($exitCode !== 0) {
            throw new RuntimeException('Failed to generate CSR: '.implode("\n", $output));
        }

        // Sign with CA (1 year)
        exec(
            sprintf(
                'sudo openssl x509 -req -days 365 -in %s -CA %s -CAkey %s -CAcreateserial -out %s -extensions v3_req -extfile %s 2>&1',
                escapeshellarg($siteCsr),
                escapeshellarg($caCert),
                escapeshellarg($caKey),
                escapeshellarg($siteCert),
                escapeshellarg($confPath)
            ),
            $output,
            $exitCode
        );
        if ($exitCode !== 0) {
            throw new RuntimeException('Failed to sign certificate: '.implode("\n", $output));
        }

        // Write nginx secure config for this site
        $this->writeSecureNginxConfig($site, $domain);

        // Cleanup CSR and conf
        $this->fs->removeFile($siteCsr);
        $this->fs->removeFile($confPath);

        return ['secured' => true, 'message' => "Site {$domain} secured with SSL"];
    }

    /**
     * Unsecure a site — remove certificate and nginx secure config.
     */
    public function unsecureSite(string $site): array
    {
        $domain = $this->config->parseDomain($site);

        if (! $this->isSecured($domain)) {
            return ['unsecured' => false, 'message' => 'Site is not secured'];
        }

        // Remove cert files
        $this->fs->removeFile($this->certPath($domain, 'crt'));
        $this->fs->removeFile($this->certPath($domain, 'key'));
        $this->fs->removeFile($this->certPath($domain, 'srl'));

        // Revert nginx config to HTTP-only
        $siteName = $this->stripDomain($site);
        if ($this->nginx->siteExists($siteName)) {
            $this->nginx->updateSiteConfig($siteName, $this->buildHttpConfig($siteName));
        }

        return ['unsecured' => true, 'message' => "Site {$domain} unsecured"];
    }

    /**
     * Remove a site's certificate.
     */
    public function removeCert(string $site): bool
    {
        $domain = $this->config->parseDomain($site);
        $removed = false;

        foreach (['crt', 'key', 'csr', 'srl', 'conf'] as $ext) {
            $path = $this->certPath($domain, $ext);
            if ($this->fs->exists($path)) {
                $this->fs->removeFile($path);
                $removed = true;
            }
        }

        return $removed;
    }

    /**
     * Get certificate details for a site.
     *
     * @return array{subject: string, issuer: string, valid_from: string, valid_to: string, expired: bool}|null
     */
    public function getCertificateInfo(string $site): ?array
    {
        $domain = $this->config->parseDomain($site);
        $certFile = $this->certPath($domain, 'crt');

        if (! $this->fs->exists($certFile)) {
            return null;
        }

        $output = [];
        exec('sudo openssl x509 -in '.escapeshellarg($certFile).' -noout -subject -issuer -dates 2>&1', $output);
        $text = implode("\n", $output);

        preg_match('/subject=(.+)/i', $text, $subject);
        preg_match('/issuer=(.+)/i', $text, $issuer);
        preg_match('/notBefore=(.+)/i', $text, $from);
        preg_match('/notAfter=(.+)/i', $text, $to);

        $validTo = isset($to[1]) ? strtotime($to[1]) : 0;

        return [
            'subject' => $subject[1] ?? '',
            'issuer' => $issuer[1] ?? '',
            'valid_from' => $from[1] ?? '',
            'valid_to' => $to[1] ?? '',
            'expired' => $validTo > 0 && $validTo < time(),
        ];
    }

    // --- Helpers ---

    /**
     * Get the path for a certificate file.
     */
    private function certPath(string $domain, string $ext): string
    {
        return $this->config->certificatesPath()."/{$domain}.{$ext}";
    }

    /**
     * Build openssl config for certificate generation.
     */
    private function buildOpenSSLConfig(string $domain): string
    {
        return <<<CONF
[req]
distinguished_name = req_distinguished_name
req_extensions = v3_req
prompt = no

[req_distinguished_name]
CN = {$domain}

[v3_req]
basicConstraints = CA:FALSE
keyUsage = digitalSignature, keyEncipherment
extendedKeyUsage = serverAuth
subjectAltName = @alt_names

[alt_names]
DNS.1 = {$domain}
DNS.2 = *.{$domain}
CONF;
    }

    /**
     * Write nginx secure (HTTPS) config for a site.
     */
    private function writeSecureNginxConfig(string $site, string $domain): void
    {
        $siteName = $this->stripDomain($site);
        $certPath = $this->certPath($domain, 'crt');
        $keyPath = $this->certPath($domain, 'key');
        $port = $this->config->getPort();
        $httpsPort = $this->config->getHttpsPort();
        $phpVersion = $this->config->getPhpVersion() ?? '8.3';

        $root = $this->getSiteRoot($siteName);
        $logPath = $this->config->logPath();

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
        fastcgi_pass unix:/run/php/php{$phpVersion}-fpm.sock;
        fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\\.ht {
        deny all;
    }
}
NGINX;

        if ($this->nginx->siteExists($siteName)) {
            $this->nginx->updateSiteConfig($siteName, $config);
        } else {
            $this->nginx->createSite($siteName, ['domain' => $domain]);
            $this->nginx->updateSiteConfig($siteName, $config);
        }
    }

    /**
     * Build a basic HTTP-only nginx config.
     */
    private function buildHttpConfig(string $siteName): string
    {
        $domain = $this->config->parseDomain($siteName);
        $port = $this->config->getPort();
        $phpVersion = $this->config->getPhpVersion() ?? '8.3';
        $root = $this->getSiteRoot($siteName);
        $logPath = $this->config->logPath();

        return <<<NGINX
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
        fastcgi_pass unix:/run/php/php{$phpVersion}-fpm.sock;
        fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\\.ht {
        deny all;
    }
}
NGINX;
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

    /**
     * Strip the domain TLD from a site name.
     * e.g., "myapp.test" → "myapp"
     */
    private function stripDomain(string $site): string
    {
        $domain = '.'.$this->config->getDomain();

        if (str_ends_with($site, $domain)) {
            return mb_substr($site, 0, -mb_strlen($domain));
        }

        return $site;
    }
}
