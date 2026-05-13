<?php

declare(strict_types=1);

namespace App\Services\Native;

use App\Services\SupraLoggerService;
use RuntimeException;

class SiteLinkService
{
    public function __construct(
        private readonly SupraConfigRepository $config,
        private readonly FileSystemHelper $fs,
        private readonly NginxConfigManager $nginx,
        private readonly SupraLoggerService $logger,
    ) {}

    /**
     * Link a directory as a named site.
     * Creates symlink: ~/.config/supra/Sites/{name} → {path}
     * Creates nginx config for the site.
     */
    public function link(string $path, string $name): string
    {
        if (! $this->fs->isDir($path)) {
            throw new RuntimeException("Directory does not exist: {$path}");
        }

        $realPath = $this->fs->realPath($path);
        $linkPath = $this->config->sitesPath()."/{$name}";

        // Check if already linked to same target
        if ($this->fs->isLink($linkPath)) {
            $currentTarget = $this->fs->readLink($linkPath);
            if ($currentTarget === $realPath) {
                return $linkPath; // Already linked, idempotent
            }
            throw new RuntimeException("Site name '{$name}' is already linked to: {$currentTarget}");
        }

        // Check if name is taken by a file (not symlink)
        if ($this->fs->exists($linkPath)) {
            throw new RuntimeException("A file already exists at: {$linkPath}");
        }

        // Create symlink
        $this->fs->symlink($realPath, $linkPath);

        // Create nginx config if not exists
        if (! $this->nginx->siteExists($name)) {
            $this->nginx->createSite($name, [
                'root' => $realPath.'/public',
            ]);
        }

        $this->logger->siteLinked($name, $realPath);

        return $linkPath;
    }

    /**
     * Unlink a site — remove symlink and nginx config.
     */
    public function unlink(string $name): bool
    {
        $linkPath = $this->config->sitesPath()."/{$name}";

        if (! $this->fs->isLink($linkPath)) {
            return false;
        }

        // Remove symlink
        $this->fs->removeFile($linkPath);

        // Remove nginx config
        $this->nginx->removeSite($name);

        $this->logger->siteUnlinked($name);

        return true;
    }

    /**
     * List all linked sites with metadata.
     *
     * @return array<int, array{name: string, path: string, url: string, secured: bool, php_version: string|null}>
     */
    public function links(): array
    {
        $sitesDir = $this->config->sitesPath();

        if (! $this->fs->isDir($sitesDir)) {
            return [];
        }

        $domain = $this->config->getDomain();
        $port = $this->config->getPort();
        $items = $this->fs->listDir($sitesDir, hidden: true);
        $sites = [];

        foreach ($items as $name) {
            $linkPath = $sitesDir.'/'.$name;

            if (! $this->fs->isLink($linkPath)) {
                continue;
            }

            $targetPath = $this->fs->readLink($linkPath);
            if ($targetPath === null) {
                continue;
            }

            $url = $this->buildUrl($name, $domain, $port);

            $sites[] = [
                'name' => $name,
                'path' => $targetPath,
                'url' => $url,
                'secured' => $this->nginx->certificateExists($name.'.'.$domain),
                'php_version' => null, // Populated by SiteIsolationService
            ];
        }

        return $sites;
    }

    /**
     * Check if a site is linked.
     */
    public function isLinked(string $name): bool
    {
        $linkPath = $this->config->sitesPath()."/{$name}";

        return $this->fs->isLink($linkPath);
    }

    /**
     * Get the target path of a linked site.
     */
    public function getLinkTarget(string $name): ?string
    {
        $linkPath = $this->config->sitesPath()."/{$name}";

        if (! $this->fs->isLink($linkPath)) {
            return null;
        }

        return $this->fs->readLink($linkPath);
    }

    /**
     * Get the URL for a linked site.
     */
    public function getSiteUrl(string $name): string
    {
        $domain = $this->config->getDomain();
        $port = $this->config->getPort();

        return $this->buildUrl($name, $domain, $port);
    }

    /**
     * Build a full URL from site name, domain, and port.
     */
    private function buildUrl(string $name, string $domain, int $port): string
    {
        $secured = $this->nginx->certificateExists($name.'.'.$domain);
        $protocol = $secured ? 'https' : 'http';
        $url = "{$protocol}://{$name}.{$domain}";

        if (($secured && $port !== 443) || (! $secured && $port !== 80)) {
            $url .= ":{$port}";
        }

        return $url;
    }
}
