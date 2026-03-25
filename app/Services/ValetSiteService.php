<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\ValetSiteServiceInterface;
use Native\Laravel\Facades\Clipboard;
use Native\Laravel\Facades\Shell;
use RuntimeException;
use Symfony\Component\Process\Process;

final class ValetSiteService implements ValetSiteServiceInterface
{
    private const VALET_CONFIG_PATH = '.config/valet/config.json';

    private const VALET_CERTS_PATH = '.config/valet/Certificates';

    public function listLinkedSites(): array
    {
        $process = new Process(['valet', 'links', '--json']);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            return [];
        }

        $output = $process->getOutput();
        $data = json_decode($output, true);

        if (! is_array($data)) {
            return [];
        }

        $sites = [];
        foreach ($data as $site) {
            if (! isset($site['site'], $site['path'])) {
                continue;
            }

            $sites[] = [
                'name' => $site['site'],
                'path' => $site['path'],
                'secured' => $this->isSecured($site['site']),
                'phpVersion' => $this->getIsolatedVersion($site['site']),
            ];
        }

        return $sites;
    }

    public function listParkedPaths(): array
    {
        $home = $this->getHomeDirectory();
        $configPath = $home.'/'.self::VALET_CONFIG_PATH;

        if (! file_exists($configPath)) {
            return [];
        }

        $config = json_decode((string) file_get_contents($configPath), true);

        if (! is_array($config) || ! isset($config['paths'])) {
            return [];
        }

        $parked = [];
        foreach ($config['paths'] as $path) {
            if (! is_string($path)) {
                continue;
            }

            if (is_dir($path)) {
                $parked[] = ['path' => $path];
            }
        }

        return $parked;
    }

    public function listSitesByPath(string $path): array
    {
        if (! is_dir($path)) {
            return [];
        }

        $entries = scandir($path);

        if ($entries === false) {
            return [];
        }

        $sites = [];

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $fullPath = $path.'/'.$entry;

            if (! is_dir($fullPath)) {
                continue;
            }

            $sites[] = [
                'name' => $entry,
                'path' => $fullPath,
                'secured' => $this->isSecured($entry),
            ];
        }

        usort($sites, static fn (array $a, array $b): int => strcmp($a['name'], $b['name']));

        return $sites;
    }

    public function link(string $path, string $name): void
    {
        if (! is_dir($path)) {
            throw new RuntimeException("Directory does not exist: {$path}");
        }

        $process = new Process(['valet', 'link', $name], $path);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to link site: '.$process->getErrorOutput());
        }
    }

    public function unlink(string $name): void
    {
        $process = new Process(['valet', 'unlink', $name]);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to unlink site: '.$process->getErrorOutput());
        }
    }

    public function park(string $path): void
    {
        if (! is_dir($path)) {
            throw new RuntimeException("Directory does not exist: {$path}");
        }

        $process = new Process(['valet', 'park'], $path);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to park path: '.$process->getErrorOutput());
        }
    }

    public function forget(string $path): void
    {
        $process = new Process(['valet', 'forget', $path]);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to forget path: '.$process->getErrorOutput());
        }
    }

    public function getTld(): string
    {
        $home = $this->getHomeDirectory();
        $configPath = $home.'/'.self::VALET_CONFIG_PATH;

        if (! file_exists($configPath)) {
            return 'test';
        }

        $config = json_decode((string) file_get_contents($configPath), true);

        if (! is_array($config) || ! isset($config['tld']) || ! is_string($config['tld'])) {
            return 'test';
        }

        return $config['tld'];
    }

    public function isSecured(string $site): bool
    {
        $home = $this->getHomeDirectory();
        $tld = $this->getTld();
        $certPath = $home.'/'.self::VALET_CERTS_PATH.'/'.$site.'.'.$tld.'.key';

        return file_exists($certPath);
    }

    public function copyUrl(string $url): void
    {
        Clipboard::text($url);
    }

    public function openFolder(string $path): void
    {
        Shell::showInFolder($path);
    }

    public function openInBrowser(string $url): void
    {
        Shell::openExternal($url);
    }

    public function secure(string $site): void
    {
        $process = new Process(['valet', 'secure', $site]);
        $process->setTimeout(60); // CA certificate generation can take time
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to secure site: '.$process->getErrorOutput());
        }
    }

    public function unsecure(string $site): void
    {
        $process = new Process(['valet', 'unsecure', $site]);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to unsecure site: '.$process->getErrorOutput());
        }
    }

    public function getIsolatedVersion(string $site): ?string
    {
        $home = $this->getHomeDirectory();
        $versionPath = $home.'/'.self::VALET_CONFIG_PATH.'/sites/'.$site.'.php_version';

        if (! file_exists($versionPath)) {
            return null;
        }

        $version = trim((string) file_get_contents($versionPath));

        return $version !== '' ? $version : null;
    }

    public function isolate(string $site, string $phpVersion): void
    {
        $process = new Process(['valet', 'isolate', $phpVersion]);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to isolate site: '.$process->getErrorOutput());
        }
    }

    public function unisolate(string $site): void
    {
        $process = new Process(['valet', 'unisolate']);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to unisolate site: '.$process->getErrorOutput());
        }
    }

    private function getHomeDirectory(): string
    {
        return (string) (getenv('HOME') ?: getenv('USERPROFILE') ?: '');
    }
}
