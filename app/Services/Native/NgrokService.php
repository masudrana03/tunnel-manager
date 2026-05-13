<?php

declare(strict_types=1);

namespace App\Services\Native;

use Symfony\Component\Process\Process;

class NgrokService
{
    private const string NGROK_API_URL = 'http://localhost:4040/api/tunnels';

    public function __construct(
        private readonly SupraConfigRepository $config,
    ) {}

    public function share(string $site): array
    {
        if (! $this->isInstalled()) {
            return [
                'success' => false,
                'message' => 'ngrok is not installed. Install it from https://ngrok.com/download',
            ];
        }

        if ($this->isSharing()) {
            $this->stop();
        }

        $domain = $this->config->parseDomain($site);
        $port = $this->config->getPort();

        $process = new Process(['ngrok', 'http', "{$domain}:{$port}"]);
        $process->setTimeout(null);
        $process->start();

        $pid = $process->getPid();

        if ($pid === null) {
            return [
                'success' => false,
                'message' => 'Failed to start ngrok process',
            ];
        }

        $this->savePid($pid);

        $url = null;
        for ($i = 0; $i < 5; $i++) {
            usleep(500000); // 500ms
            $url = $this->fetchUrl();
            if ($url !== null) {
                break;
            }
        }

        return [
            'success' => true,
            'url' => $url,
            'pid' => $pid,
            'domain' => $domain,
        ];
    }

    public function fetchUrl(): ?string
    {
        $json = @file_get_contents(self::NGROK_API_URL);

        if ($json === false) {
            return null;
        }

        $data = json_decode($json, true);

        if (! is_array($data) || ! isset($data['tunnels'])) {
            return null;
        }

        foreach ($data['tunnels'] as $tunnel) {
            if (isset($tunnel['proto']) && $tunnel['proto'] === 'https' && isset($tunnel['public_url'])) {
                return $tunnel['public_url'];
            }
        }

        foreach ($data['tunnels'] as $tunnel) {
            if (isset($tunnel['public_url'])) {
                return $tunnel['public_url'];
            }
        }

        return null;
    }

    public function stop(): void
    {
        $pid = $this->getPid();

        if ($pid > 0) {
            $process = new Process(['kill', (string) $pid]);
            $process->setTimeout(10);
            $process->run();
        }

        $this->clearPid();

        $killProcess = new Process(['pkill', '-f', 'ngrok']);
        $killProcess->setTimeout(10);
        $killProcess->run();
    }

    public function isSharing(): bool
    {
        $pid = $this->getPid();

        if ($pid <= 0) {
            return false;
        }

        $process = new Process(['kill', '-0', (string) $pid]);
        $process->setTimeout(5);
        $process->run();

        return $process->isSuccessful();
    }

    public function isInstalled(): bool
    {
        $process = new Process(['which', 'ngrok']);
        $process->setTimeout(5);
        $process->run();

        return $process->isSuccessful();
    }

    private function getPid(): int
    {
        $pidFile = $this->pidFile();

        if (! file_exists($pidFile)) {
            return 0;
        }

        $pid = (int) file_get_contents($pidFile);

        return $pid > 0 ? $pid : 0;
    }

    private function savePid(int $pid): void
    {
        $this->ensureConfigDir();

        file_put_contents($this->pidFile(), (string) $pid);
    }

    private function clearPid(): void
    {
        $pidFile = $this->pidFile();

        if (file_exists($pidFile)) {
            unlink($pidFile);
        }
    }

    private function pidFile(): string
    {
        return $this->config->configDir().'/ngrok.pid';
    }

    private function ensureConfigDir(): void
    {
        $dir = $this->config->configDir();

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }
}
