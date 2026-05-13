<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\SupraServiceInterface;
use Illuminate\Http\Request;
use Inertia\Inertia;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class SupraLogController extends Controller
{
    public function __construct(
        private readonly SupraServiceInterface $supra,
    ) {}

    /**
     * Display log viewer page.
     */
    public function index(): \Inertia\Response
    {
        return Inertia::render('supra/logs');
    }

    /**
     * Get logs for a specific service.
     */
    public function getLogs(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'service' => ['required', 'string', 'in:nginx,php-fpm,dnsmasq'],
            'lines' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ]);

        $lines = $validated['lines'] ?? 1000;
        $logs = $this->supra->getLogs($validated['service']);

        // Return last N lines
        $logLines = explode("\n", $logs);
        $lastLines = array_slice($logLines, -(int) $lines);

        return response()->json([
            'logs' => implode("\n", $lastLines),
            'service' => $validated['service'],
        ]);
    }

    /**
     * Stream logs in real-time via SSE.
     */
    public function streamLogs(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'service' => ['required', 'string', 'in:nginx,php-fpm,dnsmasq'],
        ]);

        $service = $validated['service'];
        $logPath = $this->getLogPath($service);

        return response()->stream(function () use ($logPath, $service) {
            echo "data: Connected to {$service} logs\n\n";
            ob_flush();
            flush();

            if (! file_exists($logPath)) {
                echo "data: Log file not found: {$logPath}\n\n";
                ob_flush();
                flush();

                return;
            }

            $fileSize = filesize($logPath);

            if ($fileSize === false) {
                echo "data: Unable to read log file size\n\n";
                ob_flush();
                flush();

                return;
            }

            $file = fopen($logPath, 'r');

            if ($file === false) {
                echo "data: Failed to open log file\n\n";
                ob_flush();
                flush();

                return;
            }

            // Start from end of file
            fseek($file, 0, SEEK_END);

            // Watch for new lines
            $lastSize = $fileSize;

            while (connection_status() === CONNECTION_NORMAL) {
                clearstatcache(true, $logPath);
                $currentSize = filesize($logPath);

                if ($currentSize !== false && $currentSize > $lastSize) {
                    fseek($file, (int) $lastSize);

                    while ($line = fgets($file)) {
                        $data = trim($line);
                        if ($data !== '') {
                            echo 'data: '.$data."\n\n";
                        }
                    }

                    $lastSize = $currentSize;
                }

                ob_flush();
                flush();

                usleep(250000); // 250ms polling interval
            }

            fclose($file);
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    private function getLogPath(string $service): string
    {
        return match ($service) {
            'nginx' => '/var/log/nginx/error.log',
            'php-fpm' => $this->getPhpFpmLogPath(),
            'dnsmasq' => '/var/log/dnsmasq.log',
            default => throw new InvalidArgumentException("Unknown service: {$service}"),
        };
    }

    private function getPhpFpmLogPath(): string
    {
        $versions = ['8.4', '8.3', '8.2', '8.1', '8.0', '7.4'];

        foreach ($versions as $version) {
            $path = "/var/log/php{$version}-fpm.log";
            if (file_exists($path)) {
                return $path;
            }
        }

        return '/var/log/php8.2-fpm.log'; // Default fallback
    }
}
