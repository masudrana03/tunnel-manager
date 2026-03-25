<?php

declare(strict_types=1);

namespace App\Services;

use const SIGTERM;

use App\Contracts\CloudflaredServiceInterface;
use App\Models\Project;
use App\Models\TunnelConfig;
use RuntimeException;
use Symfony\Component\Process\Process;

final class CloudflaredService implements CloudflaredServiceInterface
{
    /**
     * Check if cloudflared is installed on the system.
     */
    public function isInstalled(): bool
    {
        $process = new Process(['which', 'cloudflared']);
        $process->run();

        if (! $process->isSuccessful()) {
            return false;
        }

        // Additional check: verify the binary actually exists (prevents false positives from dpkg database)
        $binary = trim($process->getOutput());

        return $binary !== '' && file_exists($binary);
    }

    /**
     * Get the installed cloudflared version string.
     */
    public function getVersion(): string
    {
        $process = new Process(['cloudflared', '--version']);
        $process->run();

        if (! $process->isSuccessful()) {
            return '';
        }

        $output = trim($process->getOutput() ?: $process->getErrorOutput());

        return explode("\n", $output)[0] ?? '';
    }

    /**
     * Install cloudflared via the system package manager.
     */
    public function install(): void
    {
        $os = PHP_OS_FAMILY;

        if ($os === 'Darwin') {
            $process = new Process(['brew', 'install', 'cloudflare/cloudflare/cloudflared']);
            $process->setTimeout(300);
            $process->run();

            return;
        }

        // Linux: download and install the .deb package
        $arch = trim((string) shell_exec('uname -m'));
        $debArch = $arch === 'aarch64' ? 'arm64' : 'amd64';
        $url = "https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-linux-{$debArch}.deb";
        $tmpFile = sys_get_temp_dir().'/cloudflared.deb';

        $download = new Process(['curl', '-L', '-o', $tmpFile, $url]);
        $download->setTimeout(120);
        $download->run();

        if (! $download->isSuccessful()) {
            throw new RuntimeException('Failed to download cloudflared: '.$download->getErrorOutput());
        }

        // Use sudo -n for non-interactive installation (requires NOPASSWD sudoers configuration)
        $install = new Process(['sudo', '-n', 'dpkg', '-i', $tmpFile]);
        $install->setTimeout(60);
        $install->run();

        if (! $install->isSuccessful()) {
            throw new RuntimeException('Failed to install cloudflared. Configure NOPASSWD for dpkg: sudo visudo -f /etc/sudoers.d/dpkg-nopasswd');
        }
    }

    /**
     * List all cloudflared named tunnels.
     *
     * @return array<int, array{id: string, name: string, status: string}>
     */
    public function listTunnels(): array
    {
        $process = new Process(['cloudflared', 'tunnel', 'list', '--output', 'json']);
        $process->run();

        if (! $process->isSuccessful()) {
            return [];
        }

        /** @var array<int, array{id: string, name: string, status: string}> */
        $result = json_decode($process->getOutput(), true) ?? [];

        return $result;
    }

    /**
     * Check if the user is logged in to Cloudflare (cert.pem exists).
     */
    public function isLoggedIn(): bool
    {
        $home = (string) (getenv('HOME') ?: getenv('USERPROFILE') ?: '');

        return $home !== '' && file_exists($home.'/.cloudflared/cert.pem');
    }

    /**
     * Start the cloudflared login flow.
     *
     * Runs detached via nohup so the process survives the PHP request lifecycle.
     * Output is written to login.log so the auth URL can be extracted later.
     */
    public function login(): void
    {
        $logFile = $this->loginLogPath();

        // Ensure the directory exists before writing
        $dir = dirname($logFile);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        // Clear previous log so URL extraction always reads fresh output
        file_put_contents($logFile, '');

        // Resolve the full binary path to avoid PATH issues in shell_exec context
        $binaryProcess = new Process(['which', 'cloudflared']);
        $binaryProcess->run();
        $binary = trim($binaryProcess->getOutput());

        if ($binary === '') {
            file_put_contents($logFile, '__error__:cloudflared is not installed or not found in PATH');

            return;
        }

        shell_exec('nohup '.escapeshellarg($binary).' tunnel login > '.escapeshellarg($logFile).' 2>&1 &');
    }

    /**
     * Extract the Cloudflare auth URL from the login log output.
     * Returns null if the URL has not appeared yet.
     */
    public function getLoginUrl(): ?string
    {
        $logFile = $this->loginLogPath();

        if (! file_exists($logFile)) {
            return null;
        }

        $output = (string) file_get_contents($logFile);

        preg_match('/(https:\/\/dash\.cloudflare\.com[^\s]+)/i', $output, $matches);

        return $matches[1] ?? null;
    }

    /**
     * Extract any login error from the log file.
     * Returns null if no error has occurred.
     */
    public function getLoginError(): ?string
    {
        $logFile = $this->loginLogPath();

        if (! file_exists($logFile)) {
            return null;
        }

        $output = (string) file_get_contents($logFile);

        if (str_starts_with($output, '__error__:')) {
            return trim(mb_substr($output, 10));
        }

        // Detect nohup/system errors written to stderr
        if (str_contains($output, 'No such file or directory') || str_contains($output, 'command not found')) {
            return 'cloudflared is not installed or not found in PATH.';
        }

        return null;
    }

    /**
     * Create a named cloudflare tunnel and return its UUID and credentials path.
     *
     * @return array{uuid: string, credentials_path: string}
     */
    public function createTunnel(string $name): array
    {
        $process = new Process(['cloudflared', 'tunnel', 'create', $name]);
        $process->setTimeout(30);
        $process->run();

        $output = $process->getOutput().$process->getErrorOutput();

        // Parse UUID from output: "Created tunnel <name> with id <uuid>"
        preg_match('/with id ([0-9a-f-]{36})/i', $output, $matches);
        $uuid = $matches[1] ?? '';

        $home = (string) (getenv('HOME') ?: '');
        $credentialsPath = $home.'/.cloudflared/'.$uuid.'.json';

        return [
            'uuid' => $uuid,
            'credentials_path' => $credentialsPath,
        ];
    }

    /**
     * Route DNS for a tunnel to a domain.
     */
    public function routeDns(string $tunnelName, string $domain): void
    {
        $process = new Process(['cloudflared', 'tunnel', 'route', 'dns', $tunnelName, $domain]);
        $process->setTimeout(30);
        $process->run();
    }

    /**
     * Write the cloudflared config.yml for a named tunnel.
     */
    public function writeConfig(TunnelConfig $config, ?Project $project): void
    {
        $home = (string) (getenv('HOME') ?: '');
        $configPath = $home.'/.cloudflared/config.yml';

        $service = $project !== null
            ? "http://localhost:{$project->local_port}"
            : 'http_status:503';

        $yaml = implode("\n", [
            'tunnel: '.$config->tunnel_uuid,
            'credentials-file: '.$config->credentials_path,
            '',
            'ingress:',
            '  - hostname: '.$config->domain,
            '    service: '.$service,
            '  - service: http_status:404',
            '',
        ]);

        file_put_contents($configPath, $yaml);
    }

    /**
     * Start a cloudflared tunnel for the given project (non-blocking).
     * Stdout/stderr are redirected to a log file.
     *
     * Returns the OS process ID.
     */
    public function start(Project $project): int
    {
        $logFile = storage_path("app/logs/tunnel-{$project->id}.log");

        $command = ['cloudflared', 'tunnel'];

        if ($project->tunnel_name !== null && $project->tunnel_name !== '') {
            $command[] = 'run';
            $command[] = $project->tunnel_name;
        } else {
            $command[] = '--url';
            $command[] = "http://localhost:{$project->local_port}";
        }

        $logHandle = fopen($logFile, 'a');

        $process = new Process($command);
        $process->setOptions(['create_new_console' => false]);
        $process->start(function (string $type, string $data) use ($logHandle): void {
            if ($logHandle !== false) {
                fwrite($logHandle, $data);
            }
        });

        /** @var int */
        $pid = $process->getPid();

        return $pid;
    }

    /**
     * Start a named cloudflared tunnel (non-blocking). Returns PID.
     */
    public function startTunnel(TunnelConfig $config): int
    {
        $logFile = storage_path("app/logs/tunnel-config-{$config->id}.log");
        $logHandle = fopen($logFile, 'a');

        $process = new Process(['cloudflared', 'tunnel', 'run', $config->tunnel_uuid]);
        $process->setOptions(['create_new_console' => false]);
        $process->start(function (string $type, string $data) use ($logHandle): void {
            if ($logHandle !== false) {
                fwrite($logHandle, $data);
            }
        });

        /** @var int */
        $pid = $process->getPid();

        return $pid;
    }

    /**
     * Stop a running cloudflared tunnel by PID.
     */
    public function stop(int $pid): void
    {
        if (function_exists('posix_kill')) {
            posix_kill($pid, SIGTERM);
        } else {
            $process = new Process(['kill', '-TERM', (string) $pid]);
            $process->run();
        }
    }

    /**
     * Stop a named tunnel via its stored PID.
     */
    public function stopTunnel(TunnelConfig $config): void
    {
        if ($config->pid === null) {
            return;
        }

        $this->stop($config->pid);
    }

    /**
     * Check if a process is still running by PID.
     */
    public function isRunning(int $pid): bool
    {
        if (function_exists('posix_kill')) {
            return posix_kill($pid, 0);
        }

        $process = new Process(['kill', '-0', (string) $pid]);
        $process->run();

        return $process->isSuccessful();
    }

    /**
     * Read the accumulated log output for a project's tunnel.
     */
    public function getLogs(int $projectId): string
    {
        $logFile = storage_path("app/logs/tunnel-{$projectId}.log");

        if (! file_exists($logFile)) {
            return '';
        }

        return (string) file_get_contents($logFile);
    }

    /**
     * Path to the login process log file.
     */
    private function loginLogPath(): string
    {
        $home = (string) (getenv('HOME') ?: '');

        return $home.'/.cloudflared/login.log';
    }
}
