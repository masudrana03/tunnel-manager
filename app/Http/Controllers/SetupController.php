<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateTunnelAction;
use App\Contracts\CloudflaredServiceInterface;
use App\Http\Requests\SelectTunnelRequest;
use App\Http\Requests\StoreTunnelRequest;
use App\Models\AppSetting;
use App\Models\TunnelConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class SetupController extends Controller
{
    public function __construct(
        private readonly CloudflaredServiceInterface $cloudflared,
    ) {}

    public function index(): RedirectResponse
    {
        if (! $this->cloudflared->isInstalled()) {
            return redirect()->route('setup.step1');
        }

        if (! $this->cloudflared->isLoggedIn()) {
            return redirect()->route('setup.step2');
        }

        if (TunnelConfig::query()->doesntExist()) {
            return redirect()->route('setup.step3');
        }

        return redirect()->route('setup.done');
    }

    public function step1(): Response
    {
        $installed = $this->cloudflared->isInstalled();

        return Inertia::render('setup/step1', [
            'installed' => $installed,
            'version' => $installed ? $this->cloudflared->getVersion() : null,
        ]);
    }

    public function installStream(): StreamedResponse
    {
        return response()->stream(function (): void {
            echo "data: Starting cloudflared installation...\n\n";
            ob_flush();
            flush();

            $os = PHP_OS_FAMILY;
            $arch = trim((string) shell_exec('uname -m'));

            if ($os === 'Darwin') {
                $commands = [['brew', 'install', 'cloudflare/cloudflare/cloudflared']];
            } else {
                $debArch = $arch === 'aarch64' ? 'arm64' : 'amd64';
                $url = "https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-linux-{$debArch}.deb";
                $tmpFile = sys_get_temp_dir().'/cloudflared.deb';
                $commands = [
                    ['curl', '-L', '-o', $tmpFile, $url],
                    ['sudo', '-n', 'dpkg', '-i', $tmpFile],
                ];
            }

            foreach ($commands as $command) {
                $process = new \Symfony\Component\Process\Process($command);
                $process->setTimeout(300);
                $process->run(function (string $type, string $data): void {
                    foreach (explode("\n", trim($data)) as $line) {
                        if ($line !== '') {
                            echo 'data: '.$line."\n\n";
                            ob_flush();
                            flush();
                        }
                    }
                });
            }

            echo "data: __done__\n\n";
            ob_flush();
            flush();
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    public function step2(): Response
    {
        return Inertia::render('setup/step2', [
            'logged_in' => $this->cloudflared->isLoggedIn(),
        ]);
    }

    public function loginStart(): JsonResponse
    {
        $this->cloudflared->login();

        return response()->json(['started' => true]);
    }

    public function loginCheck(): JsonResponse
    {
        return response()->json(['logged_in' => $this->cloudflared->isLoggedIn()]);
    }

    public function loginUrl(): JsonResponse
    {
        return response()->json([
            'url' => $this->cloudflared->getLoginUrl(),
            'error' => $this->cloudflared->getLoginError(),
        ]);
    }

    public function status(): JsonResponse
    {
        $installed = $this->cloudflared->isInstalled();
        $loggedIn = $this->cloudflared->isLoggedIn();

        return response()->json([
            'installed' => $installed,
            'version' => $installed ? $this->cloudflared->getVersion() : null,
            'logged_in' => $loggedIn,
            'tunnels' => $loggedIn ? $this->cloudflared->listTunnels() : [],
        ]);
    }

    public function step3(): Response
    {
        return Inertia::render('setup/step3', [
            'tunnels' => $this->cloudflared->listTunnels(),
            'existing_configs' => TunnelConfig::query()->get(),
        ]);
    }

    public function createTunnel(StoreTunnelRequest $request): RedirectResponse
    {
        $data = $request->validated();

        app(CreateTunnelAction::class)->execute(
            $data['tunnel_name'],
            $data['domain'],
            $data['label'],
        );

        return redirect()->route('setup.done');
    }

    public function selectTunnel(SelectTunnelRequest $request): RedirectResponse
    {
        $data = $request->validated();

        TunnelConfig::query()->create([
            'label' => $data['label'],
            'domain' => $data['domain'],
            'tunnel_uuid' => $data['tunnel_uuid'],
            'credentials_path' => (string) (getenv('HOME') ?: '').'/.cloudflared/'.$data['tunnel_uuid'].'.json',
        ]);

        AppSetting::setValue('setup_complete', 'true');

        return redirect()->route('setup.done');
    }

    public function done(): Response
    {
        return Inertia::render('setup/done');
    }
}
