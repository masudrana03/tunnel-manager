<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\NodeServiceInterface;
use App\Http\Requests\Node\NodeSettingsRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class NodeController extends Controller
{
    public function __construct(
        private readonly NodeServiceInterface $node,
    ) {}

    public function index(): Response
    {
        $installed = $this->node->isInstalled();
        $nvmInstalled = $this->node->isNvmInstalled();
        $yarnInstalled = $this->node->isYarnInstalled();

        return Inertia::render('node/overview', [
            'installed' => $installed,
            'nvmInstalled' => $nvmInstalled,
            'nvmVersion' => $nvmInstalled ? $this->node->getNvmVersion() : null,
            'nodeVersion' => $installed ? $this->node->getNodeVersion() : null,
            'npmVersion' => $installed ? $this->node->getNpmVersion() : null,
            'yarnInstalled' => $yarnInstalled,
            'yarnVersion' => $yarnInstalled ? $this->node->getYarnVersion() : null,
        ]);
    }

    public function settings(): Response
    {
        return Inertia::render('node/settings', [
            'defaultPackageManager' => $this->node->getDefaultPackageManager(),
            'yarnInstalled' => $this->node->isYarnInstalled(),
        ]);
    }

    public function updateSettings(NodeSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $this->node->setDefaultPackageManager($data['manager']);

        return redirect()->back()->with('success', 'Settings saved.');
    }
}
