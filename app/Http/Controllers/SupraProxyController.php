<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\SupraProxyServiceInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SupraProxyController extends Controller
{
    public function __construct(
        private readonly SupraProxyServiceInterface $proxyService,
    ) {}

    /**
     * Display all Valet proxies.
     */
    public function index(): Response
    {
        return Inertia::render('supra/proxies', [
            'proxies' => $this->proxyService->listProxies(),
        ]);
    }

    /**
     * Get proxy data as JSON for refresh.
     */
    public function data(): JsonResponse
    {
        return response()->json([
            'proxies' => $this->proxyService->listProxies(),
        ]);
    }

    /**
     * Create a new proxy.
     */
    public function proxy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255', 'regex:/^[a-z0-9-]+$/'],
            'url' => ['required', 'string', 'url'],
        ]);

        try {
            $this->proxyService->proxy($validated['name'], $validated['url']);

            return redirect()->back()->with('success', "Proxy {$validated['name']} created successfully.");
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['proxy' => $e->getMessage()]);
        }
    }

    /**
     * Remove a proxy.
     */
    public function unproxy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255', 'regex:/^[a-z0-9-]+$/'],
        ]);

        try {
            $this->proxyService->unproxy($validated['name']);

            return redirect()->back()->with('success', "Proxy {$validated['name']} removed successfully.");
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['unproxy' => $e->getMessage()]);
        }
    }

    /**
     * Secure a proxy with TLS certificate.
     */
    public function secure(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255', 'regex:/^[a-z0-9-]+$/'],
        ]);

        try {
            $this->proxyService->secureProxy($validated['name']);

            return redirect()->back()->with('success', "Proxy {$validated['name']} secured successfully.");
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['secure' => $e->getMessage()]);
        }
    }

    /**
     * Unsecure a proxy (remove TLS certificate).
     */
    public function unsecure(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255', 'regex:/^[a-z0-9-]+$/'],
        ]);

        try {
            $this->proxyService->unsecureProxy($validated['name']);

            return redirect()->back()->with('success', "Proxy {$validated['name']} unsecured successfully.");
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['unsecure' => $e->getMessage()]);
        }
    }
}
