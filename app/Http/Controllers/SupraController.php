<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\SupraServiceInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

final class SupraController extends Controller
{
    public function __construct(
        private readonly SupraServiceInterface $supra,
    ) {}

    /**
     * Valet dashboard with service status.
     */
    public function dashboard(): Response
    {
        $serviceStatus = $this->supra->getServiceStatus();

        return Inertia::render('supra/dashboard', [
            'isInstalled' => $this->supra->isInstalled(),
            'version' => $this->supra->getVersion(),
            'domain' => $this->supra->domain(),
            'services' => array_values($serviceStatus),
        ]);
    }

    /**
     * Get service status as JSON.
     */
    public function status(): JsonResponse
    {
        $serviceStatus = $this->supra->getServiceStatus();

        return response()->json([
            'isInstalled' => $this->supra->isInstalled(),
            'version' => $this->supra->getVersion(),
            'domain' => $this->supra->domain(),
            'services' => array_values($serviceStatus),
        ]);
    }

    /**
     * Start all Valet daemons.
     */
    public function start(Request $request): RedirectResponse
    {
        try {
            $this->supra->startDaemons();

            return redirect()->back()->with('success', 'Valet services started successfully.');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['start' => $e->getMessage()]);
        }
    }

    /**
     * Stop all Valet daemons.
     */
    public function stop(Request $request): RedirectResponse
    {
        try {
            $this->supra->stopDaemons();

            return redirect()->back()->with('success', 'Valet services stopped successfully.');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['stop' => $e->getMessage()]);
        }
    }

    /**
     * Restart all Valet daemons.
     */
    public function restart(Request $request): RedirectResponse
    {
        try {
            $this->supra->restartDaemons();

            return redirect()->back()->with('success', 'Valet services restarted successfully.');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['restart' => $e->getMessage()]);
        }
    }

    /**
     * Get driver and system info as JSON.
     */
    public function driverInfo(): JsonResponse
    {
        try {
            $info = $this->supra->getDriverInfo();

            return response()->json($info);
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Run valet update.
     */
    public function update(): JsonResponse
    {
        try {
            $this->supra->update();

            return response()->json(['message' => 'Valet updated successfully']);
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Check whether a newer version of Valet is available.
     */
    public function checkUpdate(): JsonResponse
    {
        try {
            $current = $this->supra->getVersion();
            $latest = $this->supra->getLatestVersion();
            $isLatest = $this->supra->isLatest();

            return response()->json([
                'current' => $current,
                'latest' => $latest,
                'isLatest' => $isLatest,
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
