<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\CloudflaredServiceInterface;
use App\Contracts\GitServiceInterface;
use App\Contracts\MysqlServiceInterface;
use App\Contracts\NodeServiceInterface;
use App\Contracts\PhpVersionServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

final class AppController extends Controller
{
    private const KNOWN_APPS = ['cloudflared', 'php', 'composer', 'mysql', 'git', 'node'];

    /** @var array<int, string> */
    private const PHP_VERSIONS = ['7.4', '8.0', '8.1', '8.2', '8.3', '8.4'];

    public function __construct(
        private readonly CloudflaredServiceInterface $cloudflaredService,
        private readonly GitServiceInterface $gitService,
        private readonly MysqlServiceInterface $mysqlService,
        private readonly NodeServiceInterface $nodeService,
        private readonly PhpVersionServiceInterface $phpVersionService,
    ) {}

    public function index(): InertiaResponse
    {
        return Inertia::render('apps/index', [
            'apps' => $this->buildAppRegistry(),
        ]);
    }

    public function php(): InertiaResponse
    {
        $installed = $this->phpVersionService->getInstalledVersions();
        $cliVersion = $this->phpVersionService->getCliVersion();

        /** @var array<int, array{version: string, installed: bool, isDefault: bool}> $versions */
        $versions = array_map(fn (string $v) => [
            'version' => $v,
            'installed' => in_array($v, $installed, strict: true),
            'isDefault' => $v === $cliVersion,
        ], self::PHP_VERSIONS);

        return Inertia::render('apps/php', [
            'versions' => $versions,
            'cliVersion' => $cliVersion,
            'webVersion' => $this->phpVersionService->getWebVersion(),
        ]);
    }

    public function install(string $app): JsonResponse
    {
        if (! in_array($app, self::KNOWN_APPS, strict: true)) {
            abort(Response::HTTP_NOT_FOUND);
        }

        // Install jobs will be dispatched here in a follow-up phase.
        return response()->json(['status' => 'queued']);
    }

    /**
     * @return array<int, array{
     *     key: string,
     *     name: string,
     *     initials: string,
     *     color: string,
     *     category: string,
     *     description: string,
     *     installed: bool,
     *     url: string|null,
     *     installUrl: string|null,
     * }>
     */
    private function buildAppRegistry(): array
    {
        return [
            [
                'key' => 'cloudflared',
                'name' => 'Cloudflared',
                'initials' => 'CF',
                'color' => 'orange',
                'category' => 'Tunnel',
                'description' => 'Run and manage Cloudflare Tunnels locally.',
                'installed' => $this->cloudflaredService->isInstalled(),
                'url' => '/apps/cloudflared',
                'installUrl' => null,
            ],
            [
                'key' => 'php',
                'name' => 'PHP',
                'initials' => 'PHP',
                'color' => 'indigo',
                'category' => 'Runtime',
                'description' => 'Manage multiple PHP versions via Valet.',
                'installed' => $this->phpVersionService->getInstalledVersions() !== [],
                'url' => '/apps/php',
                'installUrl' => null,
            ],
            [
                'key' => 'composer',
                'name' => 'Composer',
                'initials' => 'CO',
                'color' => 'amber',
                'category' => 'Runtime',
                'description' => 'PHP dependency manager — install and manage packages.',
                'installed' => $this->phpVersionService->getComposerVersion() !== 'Unknown',
                'url' => '/php',
                'installUrl' => null,
            ],
            [
                'key' => 'mysql',
                'name' => 'MySQL Manager',
                'initials' => 'MY',
                'color' => 'blue',
                'category' => 'Database',
                'description' => 'Create and manage local MySQL databases.',
                'installed' => $this->mysqlService->isInstalled(),
                'url' => '/mysql',
                'installUrl' => null,
            ],
            [
                'key' => 'git',
                'name' => 'Git Manager',
                'initials' => 'GM',
                'color' => 'red',
                'category' => 'Version Control',
                'description' => 'Manage Git profiles, SSH keys, and repository discovery.',
                'installed' => $this->gitService->isInstalled(),
                'url' => '/git',
                'installUrl' => null,
            ],
            [
                'key' => 'node',
                'name' => 'Node Manager',
                'initials' => 'NJ',
                'color' => 'green',
                'category' => 'Runtime',
                'description' => 'Manage Node.js versions, npm and yarn global packages.',
                'installed' => $this->nodeService->isInstalled(),
                'url' => '/node',
                'installUrl' => null,
            ],
        ];
    }
}
