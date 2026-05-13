<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\SupraSiteServiceInterface;
use App\Http\Requests\LinkSiteRequest;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SupraSiteController extends Controller
{
    public function __construct(
        private readonly SupraSiteServiceInterface $siteService,
    ) {}

    /**
     * Display all Valet sites (linked and parked).
     */
    public function index(): Response
    {
        return Inertia::render('supra/sites', [
            'linkedSites' => $this->siteService->listLinkedSites(),
            'parkedPaths' => $this->enrichParkedPaths(),
            'tld' => $this->siteService->getTld(),
        ]);
    }

    /**
     * Link a directory as a named Valet site.
     */
    public function link(LinkSiteRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $this->siteService->link($validated['path'], $validated['name']);

            return redirect()->back()->with('success', "Site {$validated['name']} linked successfully.");
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['link' => $e->getMessage()]);
        }
    }

    /**
     * Unlink a Valet site.
     */
    public function unlink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string'],
        ]);

        try {
            $this->siteService->unlink($validated['name']);

            return redirect()->back()->with('success', "Site {$validated['name']} unlinked successfully.");
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['unlink' => $e->getMessage()]);
        }
    }

    /**
     * Park a directory for auto-serving.
     */
    public function park(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'path' => ['required', 'string'],
        ]);

        try {
            $this->siteService->park($validated['path']);

            return redirect()->back()->with('success', 'Path parked successfully.');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['park' => $e->getMessage()]);
        }
    }

    /**
     * Forget a parked path.
     */
    public function forget(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'path' => ['required', 'string'],
        ]);

        try {
            $this->siteService->forget($validated['path']);

            return redirect()->back()->with('success', 'Path forgotten successfully.');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['forget' => $e->getMessage()]);
        }
    }

    /**
     * Get sites data as JSON for refresh.
     */
    public function data(): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'linkedSites' => $this->siteService->listLinkedSites(),
            'parkedPaths' => $this->enrichParkedPaths(),
        ]);
    }

    /**
     * Secure a site with TLS certificate.
     */
    public function secure(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'site' => ['required', 'string'],
        ]);

        try {
            $this->siteService->secure($validated['site']);

            return redirect()->back()->with('success', "Site {$validated['site']} secured successfully.");
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['secure' => $e->getMessage()]);
        }
    }

    /**
     * Unsecure a site (remove TLS certificate).
     */
    public function unsecure(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'site' => ['required', 'string'],
        ]);

        try {
            $this->siteService->unsecure($validated['site']);

            return redirect()->back()->with('success', "Site {$validated['site']} unsecured successfully.");
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['unsecure' => $e->getMessage()]);
        }
    }

    /**
     * Isolate a site to a specific PHP version.
     */
    public function isolate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'site' => ['required', 'string'],
            'phpVersion' => ['required', 'string', 'regex:/^\d+\.\d+$/'],
        ]);

        try {
            $this->siteService->isolate($validated['site'], $validated['phpVersion']);

            return redirect()->back()->with('success', "Site isolated to PHP {$validated['phpVersion']}.");
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['isolate' => $e->getMessage()]);
        }
    }

    /**
     * Unisolate a site (reset to global PHP version).
     */
    public function unisolate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'site' => ['required', 'string'],
        ]);

        try {
            $this->siteService->unisolate($validated['site']);

            return redirect()->back()->with('success', 'Site reset to global PHP version.');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['unisolate' => $e->getMessage()]);
        }
    }

    /**
     * Copy a URL to the system clipboard.
     */
    public function copyUrl(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'url'],
        ]);

        try {
            $this->siteService->copyUrl($validated['url']);

            return response()->json(['success' => true]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Open a directory in the system file manager.
     */
    public function openFolder(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'path' => ['required', 'string'],
        ]);

        try {
            $this->siteService->openFolder($validated['path']);

            return response()->json(['success' => true]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Open a URL in the system default browser.
     */
    public function openInBrowser(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'url'],
        ]);

        try {
            $this->siteService->openInBrowser($validated['url']);

            return response()->json(['success' => true]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Return sites for a single parked path (lazy-loaded by the frontend).
     */
    public function pathSites(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'path' => ['required', 'string'],
        ]);

        $sites = $this->siteService->listSitesByPath($validated['path']);

        return response()->json([
            'sites' => $sites,
            'totalSites' => count($sites),
            'securedSites' => count(array_filter($sites, static fn (array $s): bool => $s['secured'])),
        ]);
    }

    /**
     * @return array<int, array{path: string, totalSites: int, securedSites: int}>
     */
    private function enrichParkedPaths(): array
    {
        return array_map(
            function (array $pathData): array {
                $sites = $this->siteService->listSitesByPath($pathData['path']);

                return [
                    'path' => $pathData['path'],
                    'totalSites' => count($sites),
                    'securedSites' => count(array_filter($sites, static fn (array $s): bool => $s['secured'])),
                ];
            },
            $this->siteService->listParkedPaths()
        );
    }
}
