<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\ValetSiteServiceInterface;
use App\Http\Requests\LinkSiteRequest;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ValetSiteController extends Controller
{
    public function __construct(
        private readonly ValetSiteServiceInterface $siteService,
    ) {}

    /**
     * Display all Valet sites (linked and parked).
     */
    public function index(): Response
    {
        return Inertia::render('valet/sites', [
            'linkedSites' => $this->siteService->listLinkedSites(),
            'parkedPaths' => $this->siteService->listParkedPaths(),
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
            'parkedPaths' => $this->siteService->listParkedPaths(),
        ]);
    }
}
