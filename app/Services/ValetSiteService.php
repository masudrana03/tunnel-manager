<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\ValetSiteServiceInterface;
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

    public function isSecured(string $site): bool
    {
        $home = $this->getHomeDirectory();
        $certPath = $home.'/'.self::VALET_CERTS_PATH.'/'.$site.'.key';

        return file_exists($certPath);
    }

    private function getHomeDirectory(): string
    {
        return (string) (getenv('HOME') ?: getenv('USERPROFILE') ?: '');
    }
}
