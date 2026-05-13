<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\SupraNgrokServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

final class SupraNgrokController extends Controller
{
    public function __construct(
        private readonly SupraNgrokServiceInterface $ngrokService,
    ) {}

    /**
     * Display the ngrok sharing page.
     */
    public function index(): Response
    {
        return Inertia::render('supra/share', [
            'isSharing' => $this->ngrokService->isSharing(),
            'shareUrl' => $this->ngrokService->isSharing() ? $this->ngrokService->fetchShareUrl() : null,
            'isNgrokInstalled' => $this->ngrokService->isNgrokInstalled(),
        ]);
    }

    /**
     * Start sharing a site via ngrok.
     */
    public function share(Request $request): JsonResponse
    {
        $site = $request->input('site');

        if (! is_string($site) || $site === '') {
            return response()->json(['error' => 'Site name is required'], 422);
        }

        try {
            $result = $this->ngrokService->shareSite($site);

            return response()->json($result);
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get the current sharing status.
     */
    public function status(): JsonResponse
    {
        return response()->json([
            'isSharing' => $this->ngrokService->isSharing(),
            'url' => $this->ngrokService->isSharing() ? $this->ngrokService->fetchShareUrl() : null,
            'isNgrokInstalled' => $this->ngrokService->isNgrokInstalled(),
        ]);
    }

    /**
     * Stop the active sharing session.
     */
    public function stop(): JsonResponse
    {
        try {
            $this->ngrokService->stopSharing();

            return response()->json(['message' => 'Sharing stopped']);
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
