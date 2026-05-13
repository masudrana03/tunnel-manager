<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\SupraInstallationServiceInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

final class SupraInstallationController extends Controller
{
    public function __construct(
        private readonly SupraInstallationServiceInterface $installer,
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
     * Install Supra.
     */
    public function install(): JsonResponse
    {
        try {
            $this->installer->install();

            return response()->json([
                'success' => true,
                'message' => 'Supra installed successfully.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Uninstall Supra.
     */
    public function uninstall(): JsonResponse
    {
        try {
            $this->installer->uninstall();

            return response()->json([
                'success' => true,
                'message' => 'Supra uninstalled successfully.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Reinstall Supra.
     */
    public function reinstall(): JsonResponse
    {
        try {
            $this->installer->reinstall();

            return response()->json([
                'success' => true,
                'message' => 'Supra reinstalled successfully.',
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
