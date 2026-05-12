<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\ValetServiceInterface;
use Inertia\Inertia;
use Inertia\Response;

final class SupraDiagnosticsController extends Controller
{
    public function __construct(
        private readonly ValetServiceInterface $valet,
    ) {}

    /**
     * Display diagnostics page.
     */
    public function index(): Response
    {
        $diagnostics = $this->valet->runDiagnostics();

        return Inertia::render('supra/diagnostics', [
            'diagnostics' => $diagnostics,
            'isInstalled' => $this->valet->isInstalled(),
            'version' => $this->valet->getVersion(),
        ]);
    }

    /**
     * Run diagnostics and return as JSON.
     */
    public function run(): \Illuminate\Http\JsonResponse
    {
        $diagnostics = $this->valet->runDiagnostics();

        return response()->json([
            'diagnostics' => $diagnostics,
            'isInstalled' => $this->valet->isInstalled(),
            'version' => $this->valet->getVersion(),
        ]);
    }
}
