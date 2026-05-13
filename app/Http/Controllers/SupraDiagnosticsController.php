<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\SupraServiceInterface;
use Inertia\Inertia;
use Inertia\Response;

final class SupraDiagnosticsController extends Controller
{
    public function __construct(
        private readonly SupraServiceInterface $supra,
    ) {}

    /**
     * Display diagnostics page.
     */
    public function index(): Response
    {
        $diagnostics = $this->supra->runDiagnostics();

        return Inertia::render('supra/diagnostics', [
            'diagnostics' => $diagnostics,
            'isInstalled' => $this->supra->isInstalled(),
            'version' => $this->supra->getVersion(),
        ]);
    }

    /**
     * Run diagnostics and return as JSON.
     */
    public function run(): \Illuminate\Http\JsonResponse
    {
        $diagnostics = $this->supra->runDiagnostics();

        return response()->json([
            'diagnostics' => $diagnostics,
            'isInstalled' => $this->supra->isInstalled(),
            'version' => $this->supra->getVersion(),
        ]);
    }
}
