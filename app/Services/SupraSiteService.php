<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\SupraSiteServiceInterface;
use App\Services\Native\SiteIsolationService;
use App\Services\Native\SiteLinkService;
use App\Services\Native\SiteParkService;
use App\Services\Native\SupraConfigRepository;
use BadMethodCallException;

class SupraSiteService implements SupraSiteServiceInterface
{
    public function __construct(
        private readonly SiteLinkService $link,
        private readonly SiteParkService $park,
        private readonly SiteIsolationService $isolation,
        private readonly SupraConfigRepository $config,
    ) {}

    public function listLinkedSites(): array
    {
        return $this->link->links();
    }

    public function listParkedPaths(): array
    {
        $paths = [];
        foreach ($this->park->list() as $path) {
            $paths[] = ['path' => $path];
        }

        return $paths;
    }

    public function listSitesByPath(string $path): array
    {
        $sites = [];
        foreach ($this->link->links() as $site) {
            if (str_starts_with($site['path'], $path)) {
                $sites[] = [
                    'name' => $site['name'],
                    'path' => $site['path'],
                    'secured' => $site['secured'],
                ];
            }
        }

        return $sites;
    }

    public function link(string $path, string $name): void
    {
        $this->link->link($path, $name);
    }

    public function unlink(string $name): void
    {
        $this->link->unlink($name);
    }

    public function park(string $path): void
    {
        $this->park->park($path);
    }

    public function forget(string $path): void
    {
        $this->park->forget($path);
    }

    public function getTld(): string
    {
        return $this->config->getDomain();
    }

    public function isSecured(string $site): bool
    {
        foreach ($this->link->links() as $linked) {
            if ($linked['name'] === $site) {
                return $linked['secured'];
            }
        }

        return false;
    }

    public function copyUrl(string $url): void
    {
        $process = \Symfony\Component\Process\Process::fromShellCommandline('echo '.escapeshellarg($url).' | xclip -selection clipboard');
        $process->run();
    }

    public function openFolder(string $path): void
    {
        $process = new \Symfony\Component\Process\Process(['xdg-open', $path]);
        $process->run();
    }

    public function openInBrowser(string $url): void
    {
        $process = new \Symfony\Component\Process\Process(['xdg-open', $url]);
        $process->run();
    }

    public function secure(string $site): void
    {
        throw new BadMethodCallException('Certificate management not implemented');
    }

    public function unsecure(string $site): void
    {
        throw new BadMethodCallException('Certificate management not implemented');
    }

    public function getIsolatedVersion(string $site): ?string
    {
        return $this->isolation->getIsolatedVersion($site);
    }

    public function isolate(string $site, string $phpVersion): void
    {
        $this->isolation->isolate($site, $phpVersion);
    }

    public function unisolate(string $site): void
    {
        $this->isolation->unisolate($site);
    }
}
