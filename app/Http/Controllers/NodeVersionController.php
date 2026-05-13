<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\NodeServiceInterface;
use App\Http\Requests\Node\SetNodeVersionRequest;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class NodeVersionController extends Controller
{
    public function __construct(
        private readonly NodeServiceInterface $node,
    ) {}

    public function index(): Response
    {
        return Inertia::render('node/versions', [
            'versions' => $this->node->getInstalledVersions(),
            'nvmInstalled' => $this->node->isNvmInstalled(),
        ]);
    }

    public function install(SetNodeVersionRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $this->node->installVersion($data['version']);

            return redirect()->back()->with('success', "Node {$data['version']} installed successfully.");
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['version' => $e->getMessage()]);
        }
    }

    public function setDefault(SetNodeVersionRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $this->node->setDefaultVersion($data['version']);

            return redirect()->back()->with('success', "Node {$data['version']} set as default.");
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['version' => $e->getMessage()]);
        }
    }

    public function destroy(string $version): JsonResponse
    {
        abort_unless(preg_match('/^[0-9.]+$/', $version), 422, 'Invalid version');

        try {
            $this->node->uninstallVersion($version);

            return response()->json(['message' => "Node {$version} uninstalled successfully."]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
