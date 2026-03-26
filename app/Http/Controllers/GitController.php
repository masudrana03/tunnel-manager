<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\GitServiceInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

final class GitController
{
    public function __construct(
        private GitServiceInterface $gitService,
    ) {}

    /**
     * Display the Git management page.
     */
    public function index(Request $request): Response
    {
        return inertia('git/index', [
            'installed' => $this->gitService->isInstalled(),
            'version' => $this->gitService->getVersion(),
            'binaryPath' => $this->gitService->getBinaryPath(),
            'config' => $this->gitService->getGlobalConfig(),
            'userName' => $this->gitService->getGlobalUserName(),
            'userEmail' => $this->gitService->getGlobalUserEmail(),
            'defaultBranch' => $this->gitService->getDefaultBranch(),
            'sshKeys' => $this->gitService->listSshKeys(),
        ]);
    }

    /**
     * Update global Git configuration.
     */
    public function updateConfig(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'userName' => ['nullable', 'string', 'max:255'],
            'userEmail' => ['nullable', 'email', 'max:255'],
            'defaultBranch' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validated['userName'] !== null) {
            $this->gitService->setGlobalUserName($validated['userName']);
        }

        if ($validated['userEmail'] !== null) {
            $this->gitService->setGlobalUserEmail($validated['userEmail']);
        }

        if ($validated['defaultBranch'] !== null) {
            $this->gitService->setDefaultBranch($validated['defaultBranch']);
        }

        return back()->with('success', 'Git configuration updated successfully.');
    }

    /**
     * Generate a new SSH key.
     */
    public function generateSshKey(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'passphrase' => ['nullable', 'string'],
            'type' => ['nullable', 'in:rsa,ed25519,ecdsa'],
            'comment' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $result = $this->gitService->generateSshKey([
                'email' => $validated['email'],
                'passphrase' => $validated['passphrase'] ?? '',
                'type' => $validated['type'] ?? 'ed25519',
                'comment' => $validated['comment'] ?? 'tunnel-manager',
            ]);

            return back()->with('success', 'SSH key generated successfully.')
                ->with('newKeyPath', $result['path']);
        } catch (Exception $e) {
            return back()->with('error', 'Failed to generate SSH key: '.$e->getMessage());
        }
    }

    /**
     * Get SSH key public content.
     */
    public function getSshPublicKey(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'path' => ['required', 'string'],
        ]);

        $content = $this->gitService->getPublicKeyContent($validated['path']);

        if ($content === '') {
            return response()->json(['error' => 'Public key not found'], 404);
        }

        return response()->json(['publicKey' => $content]);
    }

    /**
     * Test SSH connection.
     */
    public function testSshConnection(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'host' => ['required', 'string'],
            'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'keyPath' => ['nullable', 'string'],
        ]);

        $result = $this->gitService->testSshConnection([
            'host' => $validated['host'],
            'port' => $validated['port'] ?? 22,
            'keyPath' => $validated['keyPath'] ?? null,
        ]);

        return response()->json($result);
    }

    /**
     * Scan for Git repositories.
     */
    public function scanRepositories(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'paths' => ['required', 'array'],
            'paths.*' => ['string'],
        ]);

        $repos = $this->gitService->scanRepositories($validated['paths']);

        return response()->json(['repositories' => $repos]);
    }

    /**
     * Clone a Git repository.
     */
    public function cloneRepository(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'url'],
            'destination' => ['required', 'string'],
            'branch' => ['nullable', 'string'],
            'depth' => ['nullable', 'integer', 'min:1'],
        ]);

        try {
            $result = $this->gitService->cloneRepository([
                'url' => $validated['url'],
                'destination' => $validated['destination'],
                'branch' => $validated['branch'] ?? null,
                'depth' => $validated['depth'] ?? null,
            ]);

            return response()->json($result);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get repository status.
     */
    public function repositoryStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'path' => ['required', 'string'],
        ]);

        $status = $this->gitService->getRepositoryStatus($validated['path']);

        return response()->json($status);
    }

    /**
     * Install Git using the system's package manager.
     */
    public function install(Request $request): JsonResponse
    {
        try {
            $this->gitService->installGit();

            return response()->json([
                'success' => true,
                'message' => 'Git installed successfully.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
