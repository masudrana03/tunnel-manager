<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\ValetServiceInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ValetController extends Controller
{
    public function __construct(
        private readonly ValetServiceInterface $valet,
    ) {}

    /**
     * Valet dashboard with service status.
     */
    public function dashboard(): Response
    {
        $serviceStatus = $this->valet->getServiceStatus();

        return Inertia::render('valet/dashboard', [
            'isInstalled' => $this->valet->isInstalled(),
            'version' => $this->valet->getVersion(),
            'domain' => $this->valet->domain(),
            'services' => array_values($serviceStatus),
        ]);
    }

    /**
     * Get service status as JSON.
     */
    public function status(): JsonResponse
    {
        $serviceStatus = $this->valet->getServiceStatus();

        return response()->json([
            'isInstalled' => $this->valet->isInstalled(),
            'version' => $this->valet->getVersion(),
            'domain' => $this->valet->domain(),
            'services' => array_values($serviceStatus),
        ]);
    }

    /**
     * Start all Valet daemons.
     */
    public function start(Request $request): RedirectResponse
    {
        try {
            $this->valet->startDaemons();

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
            $this->valet->stopDaemons();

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
            $this->valet->restartDaemons();

            return redirect()->back()->with('success', 'Valet services restarted successfully.');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['restart' => $e->getMessage()]);
        }
    }
}
