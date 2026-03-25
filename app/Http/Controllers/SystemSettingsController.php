<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ComposerRemoveRequest;
use App\Http\Requests\SaveSudoPasswordRequest;
use App\Http\Requests\SwitchPhpRequest;
use App\Models\AppSetting;
use App\Services\ComposerService;
use App\Services\PhpVersionService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Crypt;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class SystemSettingsController extends Controller
{
    public function __construct(
        private readonly PhpVersionService $php,
        private readonly ComposerService $composer,
    ) {}

    /**
     * System settings page (sudo password, etc.).
     */
    public function systemSettings(): Response
    {
        return Inertia::render('settings/system', [
            'hasPassword' => AppSetting::getValue('sudo_password') !== null,
        ]);
    }

    /**
     * Save (or clear) the sudo password used for system operations.
     */
    public function saveSudoPassword(SaveSudoPasswordRequest $request): RedirectResponse
    {
        $password = $request->validated()['password'] ?? null;

        if ($password === null || $password === '') {
            AppSetting::query()->where('key', 'sudo_password')->delete();
        } else {
            AppSetting::setValue('sudo_password', Crypt::encrypt($password));
        }

        return redirect()->back();
    }

    /**
     * PHP & Composer settings page.
     */
    public function phpComposer(): Response
    {
        $status = [
            'cli_version' => $this->php->getCliVersion(),
            'web_version' => $this->php->getWebVersion(),
            'installed_versions' => $this->php->getInstalledVersions(),
            'composer_version' => $this->composer->getComposerVersion(),
        ];

        return Inertia::render('settings/php-composer', [
            'initialStatus' => $status,
        ]);
    }

    /**
     * Get current PHP and Composer status (JSON).
     */
    public function status(): JsonResponse
    {
        return response()->json([
            'cli_version' => $this->php->getCliVersion(),
            'web_version' => $this->php->getWebVersion(),
            'installed_versions' => $this->php->getInstalledVersions(),
            'composer_version' => $this->composer->getComposerVersion(),
        ]);
    }

    /**
     * Switch PHP version.
     */
    public function switchPhp(SwitchPhpRequest $request): RedirectResponse
    {
        $version = $request->validated()['version'];

        try {
            $this->php->switchVersion($version);
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['switch' => $e->getMessage()]);
        }

        return redirect()->back();
    }

    /**
     * Stream composer install output.
     */
    public function composerInstall(): StreamedResponse
    {
        return response()->stream(function (): void {
            echo "data: Starting composer install...\n\n";
            ob_flush();
            flush();

            try {
                $this->composer->install(function (string $data): void {
                    echo 'data: '.$data."\n\n";
                    ob_flush();
                    flush();
                });

                echo "data: __done__\n\n";
                ob_flush();
                flush();
            } catch (Exception $e) {
                echo 'data: __error__: '.$e->getMessage()."\n\n";
                ob_flush();
                flush();
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * Uninstall a composer package.
     */
    public function composerRemove(ComposerRemoveRequest $request): JsonResponse
    {
        $package = $request->validated()['package'];

        try {
            $this->composer->removePackage($package);

            return response()->json([
                'success' => true,
                'message' => 'Package '.$package.' removed successfully',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Stream composer reinstall output.
     */
    public function composerReinstall(): StreamedResponse
    {
        return response()->stream(function (): void {
            echo "data: Removing vendor directory and reinstalling...\n\n";
            ob_flush();
            flush();

            try {
                $this->composer->reinstall(function (string $data): void {
                    echo 'data: '.$data."\n\n";
                    ob_flush();
                    flush();
                });

                echo "data: __done__\n\n";
                ob_flush();
                flush();
            } catch (Exception $e) {
                echo 'data: __error__: '.$e->getMessage()."\n\n";
                ob_flush();
                flush();
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * Get installed composer packages.
     */
    public function composerPackages(): JsonResponse
    {
        try {
            $packages = $this->composer->getInstalledPackages();

            return response()->json([
                'packages' => $packages,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'packages' => [],
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
