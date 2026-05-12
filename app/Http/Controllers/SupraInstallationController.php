<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\ValetInstallationServiceInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SupraInstallationController extends Controller
{
    public function __construct(
        private readonly ValetInstallationServiceInterface $installer,
    ) {}

    /**
     * Display installation/management page.
     */
    public function index(): Response
    {
        return Inertia::render('supra/install', [
            'isInstalled' => $this->installer->isInstalled(),
            'requirements' => $this->installer->checkRequirements(),
            'installerUrl' => $this->installer->getInstallerUrl(),
        ]);
    }

    /**
     * Install Valet Linux+.
     */
    public function install(Request $request): JsonResponse
    {
        try {
            $this->installer->install();

            return response()->json([
                'success' => true,
                'message' => 'Valet Linux+ installed successfully.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Uninstall Valet Linux+.
     */
    public function uninstall(Request $request): JsonResponse
    {
        try {
            $this->installer->uninstall();

            return response()->json([
                'success' => true,
                'message' => 'Valet Linux+ uninstalled successfully.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Reinstall Valet Linux+.
     */
    public function reinstall(Request $request): JsonResponse
    {
        try {
            $this->installer->reinstall();

            return response()->json([
                'success' => true,
                'message' => 'Valet Linux+ reinstalled successfully.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Check system requirements.
     */
    public function checkRequirements(): JsonResponse
    {
        return response()->json([
            'requirements' => $this->installer->checkRequirements(),
        ]);
    }
}
