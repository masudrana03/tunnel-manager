<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\ValetNgrokServiceInterface;
use RuntimeException;
use Symfony\Component\Process\Process;

final class ValetNgrokService implements ValetNgrokServiceInterface
{
    private const string PID_FILE = '/tmp/valet-ngrok.pid';

    /**
     * Start sharing a Valet site via ngrok.
     *
     * @return array{url: string, pid: int}
     */
    public function shareSite(string $site): array
    {
        if (! $this->isNgrokInstalled()) {
            throw new RuntimeException('ngrok is not installed. Install it from https://ngrok.com/download');
        }

        // Stop any existing sharing session
        if ($this->isSharing()) {
            $this->stopSharing();
        }

        // Start sharing in background
        $process = new Process(['valet', 'share', $site]);
        $process->setTimeout(null); // Runs indefinitely
        $process->start();

        $pid = $process->getPid();

        if ($pid === null) {
            throw new RuntimeException('Failed to start sharing session');
        }

        // Save PID for later
        file_put_contents(self::PID_FILE, (string) $pid);

        // Wait briefly for ngrok to establish connection
        sleep(2);

        $url = $this->fetchShareUrl() ?? '';

        return ['url' => $url, 'pid' => $pid];
    }

    /**
     * Fetch the current public share URL from ngrok.
     */
    public function fetchShareUrl(): ?string
    {
        // Try fetching from ngrok's local API
        $process = new Process(['valet', 'fetch-share-url']);
        $process->setTimeout(10);
        $process->run();

        if ($process->isSuccessful()) {
            $url = trim($process->getOutput());
            if ($url !== '') {
                return $url;
            }
        }

        // Try ngrok local API directly
        $json = @file_get_contents('http://localhost:4040/api/tunnels');

        if ($json === false) {
            return null;
        }

        /** @var array{tunnels?: array<int, array{public_url?: string, proto?: string}>}|false $data */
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

    /**
     * Stop the active sharing session.
     */
    public function stopSharing(): void
    {
        if (file_exists(self::PID_FILE)) {
            $pid = (int) file_get_contents(self::PID_FILE);

            if ($pid > 0) {
                $process = new Process(['kill', (string) $pid]);
                $process->setTimeout(10);
                $process->run();
            }

            unlink(self::PID_FILE);
        }

        // Also kill any lingering ngrok processes
        $killProcess = new Process(['pkill', '-f', 'ngrok']);
        $killProcess->setTimeout(10);
        $killProcess->run();
    }

    /**
     * Check if a sharing session is currently active.
     */
    public function isSharing(): bool
    {
        if (! file_exists(self::PID_FILE)) {
            return false;
        }

        $pid = (int) file_get_contents(self::PID_FILE);

        if ($pid <= 0) {
            return false;
        }

        $process = new Process(['kill', '-0', (string) $pid]);
        $process->setTimeout(5);
        $process->run();

        return $process->isSuccessful();
    }

    /**
     * Check whether ngrok is installed on the system.
     */
    public function isNgrokInstalled(): bool
    {
        $process = new Process(['which', 'ngrok']);
        $process->setTimeout(5);
        $process->run();

        return $process->isSuccessful();
    }
}
