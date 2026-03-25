<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\ValetProxyServiceInterface;
use RuntimeException;
use Symfony\Component\Process\Process;

final class ValetProxyService implements ValetProxyServiceInterface
{
    private const VALET_CERTS_PATH = '.config/valet/Certificates';

    public function listProxies(): array
    {
        $process = new Process(['valet', 'proxies', '--json']);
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

        $proxies = [];
        foreach ($data as $proxy) {
            if (! isset($proxy['name'], $proxy['url'])) {
                continue;
            }

            $proxies[] = [
                'name' => $proxy['name'],
                'url' => $proxy['url'],
                'secured' => $this->isProxySecured($proxy['name']),
            ];
        }

        return $proxies;
    }

    public function proxy(string $name, string $url): void
    {
        $process = new Process(['valet', 'proxy', $name, $url]);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to create proxy: '.$process->getErrorOutput());
        }
    }

    public function unproxy(string $name): void
    {
        $process = new Process(['valet', 'unproxy', $name]);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to remove proxy: '.$process->getErrorOutput());
        }
    }

    public function isProxySecured(string $name): bool
    {
        $home = $this->getHomeDirectory();
        $certPath = $home.'/'.self::VALET_CERTS_PATH.'/'.$name.'.key';

        return file_exists($certPath);
    }

    public function secureProxy(string $name): void
    {
        $process = new Process(['valet', 'secure', $name]);
        $process->setTimeout(60);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to secure proxy: '.$process->getErrorOutput());
        }
    }

    public function unsecureProxy(string $name): void
    {
        $process = new Process(['valet', 'unsecure', $name]);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to unsecure proxy: '.$process->getErrorOutput());
        }
    }

    private function getHomeDirectory(): string
    {
        return (string) (getenv('HOME') ?: getenv('USERPROFILE') ?: '');
    }
}
