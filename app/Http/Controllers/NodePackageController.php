<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\NodeServiceInterface;
use App\Http\Requests\Node\NodePackageRequest;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class NodePackageController extends Controller
{
    public function __construct(
        private readonly NodeServiceInterface $node,
    ) {}

    public function index(): Response
    {
        $defaultManager = $this->node->getDefaultPackageManager();

        try {
            $npmPackages = $this->node->listGlobalPackages('npm');
        } catch (Exception) {
            $npmPackages = [];
        }

        try {
            $yarnPackages = $this->node->isYarnInstalled()
                ? $this->node->listGlobalPackages('yarn')
                : [];
        } catch (Exception) {
            $yarnPackages = [];
        }

        return Inertia::render('node/packages', [
            'npmPackages' => $npmPackages,
            'yarnPackages' => $yarnPackages,
            'defaultManager' => $defaultManager,
        ]);
    }

    public function store(NodePackageRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            $this->node->installGlobalPackage($data['package'], $data['manager']);

            return response()->json(['message' => "{$data['package']} installed successfully."]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function destroy(string $package, Request $request): JsonResponse
    {
        abort_unless(preg_match('/^[@a-zA-Z0-9\/_.\-]+$/', $package), 422, 'Invalid package name');

        $manager = (string) $request->query('manager', 'npm');

        if (! in_array($manager, ['npm', 'yarn'], strict: true)) {
            $manager = 'npm';
        }

        try {
            $this->node->uninstallGlobalPackage($package, $manager);

            return response()->json(['message' => "{$package} uninstalled successfully."]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
