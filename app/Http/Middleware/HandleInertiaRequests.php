<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Contracts\CloudflaredServiceInterface;
use App\Contracts\GitServiceInterface;
use App\Contracts\MysqlServiceInterface;
use App\Contracts\NodeServiceInterface;
use App\Contracts\PhpVersionServiceInterface;
use App\Contracts\SupraServiceInterface;
use App\Models\AppSetting;
use Illuminate\Http\Request;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    public function __construct(
        private readonly CloudflaredServiceInterface $cloudflaredService,
        private readonly GitServiceInterface $gitService,
        private readonly MysqlServiceInterface $mysqlService,
        private readonly NodeServiceInterface $nodeService,
        private readonly SupraServiceInterface $supraService,
        private readonly PhpVersionServiceInterface $phpVersionService,
    ) {}

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
            ],
            'setup' => [
                'complete' => AppSetting::getValue('setup_complete') === 'true',
            ],
            'connectedApps' => [
                'cloudflared' => $this->cloudflaredService->isInstalled(),
                'git' => $this->gitService->isInstalled(),
                'mysql' => $this->mysqlService->isInstalled(),
                'node' => $this->nodeService->isInstalled(),
                'valet' => $this->supraService->isInstalled(),
                'php' => $this->phpVersionService->getInstalledVersions() !== [],
                'composer' => $this->phpVersionService->getComposerVersion() !== 'Unknown',
                'files' => true, // File manager is always available
                'media' => true, // Media gallery is always available
            ],
            'hasSudoPassword' => AppSetting::getValue('sudo_password') !== null,
        ];
    }
}
