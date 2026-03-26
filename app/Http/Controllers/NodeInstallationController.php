<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\NodeServiceInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class NodeInstallationController extends Controller
{
    public function __construct(
        private readonly NodeServiceInterface $node,
    ) {}

    public function index(): Response
    {
        return Inertia::render('node/install', [
            'nvmInstalled' => $this->node->isNvmInstalled(),
            'nodeInstalled' => $this->node->isInstalled(),
        ]);
    }

    public function installNvm(Request $request): JsonResponse
    {
        try {
            $this->node->installNvm();

            return response()->json([
                'success' => true,
                'message' => 'NVM installed successfully. Please restart the application.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
