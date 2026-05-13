<?php

declare(strict_types=1);

namespace App\Services\Native;

use RuntimeException;

class SiteParkService
{
    public function __construct(
        private readonly SupraConfigRepository $config,
        private readonly FileSystemHelper $fs,
    ) {}

    /**
     * Park a directory — any subdirectory becomes a site.
     * Adds path to config.json paths array.
     */
    public function park(string $path): void
    {
        if (! $this->fs->isDir($path)) {
            throw new RuntimeException("Directory does not exist: {$path}");
        }

        $realPath = $this->fs->realPath($path);

        $paths = $this->config->getPaths();
        if (in_array($realPath, $paths, true)) {
            return; // Already parked, idempotent
        }

        $this->config->addPath($realPath);
    }

    /**
     * Forget (unpark) a directory.
     * Removes path from config.json paths array.
     */
    public function forget(string $path): bool
    {
        $realPath = $this->fs->realPath($path);
        $paths = $this->config->getPaths();

        if (! in_array($realPath, $paths, true)) {
            return false;
        }

        $this->config->removePath($realPath);

        return true;
    }

    /**
     * Get all parked paths (only existing directories).
     *
     * @return array<int, array{path: string, site_count: int}>
     */
    public function parkedPaths(): array
    {
        $paths = $this->config->getPaths();
        $result = [];

        foreach ($paths as $path) {
            if (! is_dir($path)) {
                continue;
            }

            $sites = $this->sitesByPath($path);

            $result[] = [
                'path' => $path,
                'site_count' => count($sites),
            ];
        }

        return $result;
    }

    /**
     * Discover all sites within a parked path.
     * Scans directory for subdirectories that look like projects.
     *
     * @return array<int, array{name: string, path: string, url: string}>
     */
    public function sitesByPath(string $path): array
    {
        if (! is_dir($path)) {
            return [];
        }

        $domain = $this->config->getDomain();
        $port = $this->config->getPort();
        $items = $this->fs->listDir($path);
        $sites = [];

        foreach ($items as $name) {
            $fullPath = $path.'/'.$name;

            if (! is_dir($fullPath)) {
                continue;
            }

            // Skip hidden dirs and common non-project dirs
            if (str_starts_with($name, '.')) {
                continue;
            }

            $sites[] = [
                'name' => $name,
                'path' => $fullPath,
                'url' => $this->buildUrl($name, $domain, $port),
            ];
        }

        return $sites;
    }

    /**
     * Check if a path is parked.
     */
    public function isParked(string $path): bool
    {
        $realPath = $this->fs->realPath($path);

        return in_array($realPath, $this->config->getPaths(), true);
    }

    /**
     * Get all sites across all parked paths.
     *
     * @return array<int, array{name: string, path: string, url: string, parked_path: string}>
     */
    public function allParkedSites(): array
    {
        $paths = $this->config->getPaths();
        $allSites = [];

        foreach ($paths as $path) {
            if (! is_dir($path)) {
                continue;
            }

            $sites = $this->sitesByPath($path);

            foreach ($sites as $site) {
                $site['parked_path'] = $path;
                $allSites[] = $site;
            }
        }

        return $allSites;
    }

    /**
     * Build URL from site name, domain, port.
     */
    private function buildUrl(string $name, string $domain, int $port): string
    {
        $url = "http://{$name}.{$domain}";

        if ($port !== 80) {
            $url .= ":{$port}";
        }

        return $url;
    }
}
