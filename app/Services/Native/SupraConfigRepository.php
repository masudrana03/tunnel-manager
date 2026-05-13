<?php

declare(strict_types=1);

namespace App\Services\Native;

use RuntimeException;

class SupraConfigRepository
{
    private const CONFIG_DIR = '.config/supra';

    private const CONFIG_FILE = 'config.json';

    private const DEFAULT_DOMAIN = 'test';

    private const DEFAULT_PORT = 80;

    private const DEFAULT_HTTPS_PORT = 443;

    /**
     * Get the full path to the Supra config directory.
     */
    public function configDir(): string
    {
        return $this->homeDir().'/'.self::CONFIG_DIR;
    }

    /**
     * Get the full path to the Supra config file.
     */
    public function configPath(): string
    {
        return $this->configDir().'/'.self::CONFIG_FILE;
    }

    /**
     * Check if Supra config exists.
     */
    public function exists(): bool
    {
        return file_exists($this->configPath());
    }

    /**
     * Read the entire config as an array.
     *
     * @return array<string, mixed>
     */
    public function read(): array
    {
        if (! $this->exists()) {
            return $this->defaultConfig();
        }

        $content = file_get_contents($this->configPath());
        if ($content === false) {
            return $this->defaultConfig();
        }

        $config = json_decode($content, true);
        if (! is_array($config)) {
            return $this->defaultConfig();
        }

        return $config;
    }

    /**
     * Write the entire config array to disk.
     */
    public function write(array $config): void
    {
        $this->ensureConfigDir();

        $encoded = json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        if ($encoded === false) {
            throw new RuntimeException('Failed to encode Supra config as JSON');
        }

        $json = $encoded.PHP_EOL;

        $written = file_put_contents($this->configPath(), $json);
        if ($written === false) {
            throw new RuntimeException('Failed to write Supra config: '.$this->configPath());
        }

        $user = $this->currentUser();
        if ($user !== '') {
            chown($this->configPath(), $user);
        }
    }

    /**
     * Get a specific config value.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $config = $this->read();

        return $config[$key] ?? $default;
    }

    /**
     * Set a specific config value.
     */
    public function set(string $key, mixed $value): void
    {
        $config = $this->read();
        $config[$key] = $value;
        $this->write($config);
    }

    // --- Domain ---

    public function getDomain(): string
    {
        return $this->get('domain', self::DEFAULT_DOMAIN);
    }

    public function setDomain(string $tld): void
    {
        $this->set('domain', $tld);
    }

    // --- Ports ---

    public function getPort(): int
    {
        return (int) $this->get('port', self::DEFAULT_PORT);
    }

    public function setPort(int $port): void
    {
        $this->set('port', $port);
    }

    public function getHttpsPort(): int
    {
        return (int) $this->get('https_port', self::DEFAULT_HTTPS_PORT);
    }

    public function setHttpsPort(int $port): void
    {
        $this->set('https_port', $port);
    }

    // --- Paths ---

    /**
     * @return array<int, string>
     */
    public function getPaths(): array
    {
        return $this->get('paths', []);
    }

    public function addPath(string $path, bool $prepend = false): void
    {
        $config = $this->read();
        $paths = $config['paths'] ?? [];

        if ($prepend) {
            array_unshift($paths, $path);
        } else {
            $paths[] = $path;
        }

        $config['paths'] = array_values(array_unique($paths));
        $this->write($config);
    }

    public function removePath(string $path): void
    {
        $config = $this->read();
        $config['paths'] = array_values(array_filter(
            $config['paths'] ?? [],
            static fn (string $p): bool => $p !== $path
        ));
        $this->write($config);
    }

    // --- PHP Version ---

    public function getPhpVersion(): ?string
    {
        return $this->get('php_version');
    }

    public function setPhpVersion(string $version): void
    {
        $this->set('php_version', $version);
    }

    // --- MySQL ---

    /**
     * @return array{user?: string, password?: string}
     */
    public function getMysqlConfig(): array
    {
        return $this->get('mysql', []);
    }

    public function setMysqlConfig(array $config): void
    {
        $this->set('mysql', $config);
    }

    // --- Directory Paths ---

    public function sitesPath(): string
    {
        return $this->configDir().'/Sites';
    }

    public function certificatesPath(?string $append = null): string
    {
        $path = $this->configDir().'/Certificates';

        if ($append !== null) {
            return $path.'/'.$append;
        }

        return $path;
    }

    public function nginxPath(?string $append = null): string
    {
        $path = $this->configDir().'/Nginx';

        if ($append !== null) {
            return $path.'/'.$append;
        }

        return $path;
    }

    public function logPath(?string $append = null): string
    {
        $path = $this->configDir().'/Log';

        if ($append !== null) {
            return $path.'/'.$append;
        }

        return $path;
    }

    public function driversPath(): string
    {
        return $this->configDir().'/Drivers';
    }

    // --- Initialization ---

    /**
     * Initialize the Supra config directory and default config.
     */
    public function install(): void
    {
        $this->ensureConfigDir();
        $this->ensureDir($this->sitesPath());
        $this->ensureDir($this->certificatesPath());
        $this->ensureDir($this->nginxPath());
        $this->ensureDir($this->logPath());
        $this->ensureDir($this->driversPath());

        // Create default config if not exists
        if (! $this->exists()) {
            $this->write($this->defaultConfig());
        }

        // Create nginx error log file
        $logFile = $this->logPath().'/nginx-error.log';
        if (! file_exists($logFile)) {
            touch($logFile);
        }
    }

    /**
     * Remove the entire Supra config directory.
     */
    public function uninstall(): void
    {
        $dir = $this->configDir();
        if (is_dir($dir)) {
            $this->removeDirectory($dir);
        }
    }

    // --- Helpers ---

    /**
     * Parse a site name into a full domain.
     */
    public function parseDomain(string $siteName): string
    {
        $domain = $this->getDomain();
        if (! str_ends_with($siteName, '.'.$domain)) {
            return $siteName.'.'.$domain;
        }

        return $siteName;
    }

    /**
     * @return array{domain: string, paths: array<int, string>, port: int}
     */
    private function defaultConfig(): array
    {
        return [
            'domain' => self::DEFAULT_DOMAIN,
            'paths' => [],
            'port' => self::DEFAULT_PORT,
        ];
    }

    private function ensureConfigDir(): void
    {
        $this->ensureDir($this->configDir());
    }

    private function ensureDir(string $path): void
    {
        if (! is_dir($path)) {
            mkdir($path, 0755, true);
        }

        $user = $this->currentUser();
        if ($user !== '' && function_exists('posix_getpwuid')) {
            chown($path, $user);
        }
    }

    private function removeDirectory(string $dir): void
    {
        $items = scandir($dir);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $dir.'/'.$item;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }

        rmdir($dir);
    }

    private function homeDir(): string
    {
        return (string) (getenv('HOME') ?: getenv('USERPROFILE') ?: '/root');
    }

    private function currentUser(): string
    {
        if (function_exists('posix_getpwuid')) {
            $info = posix_getpwuid(posix_getuid());
            if (is_array($info) && isset($info['name'])) {
                return $info['name'];
            }
        }

        return (string) getenv('USER') ?: '';
    }
}
