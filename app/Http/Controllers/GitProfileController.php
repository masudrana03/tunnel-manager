<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\GitServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Response;

final class GitProfileController extends Controller
{
    public function __construct(
        private GitServiceInterface $gitService,
    ) {}

    /**
     * Display the profiles management page.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        if ($user === null) {
            abort(401);
        }

        return inertia('git/profiles', [
            'profiles' => $this->gitService->getProfiles($user->id),
            'activeProfile' => $this->gitService->getActiveProfile($user->id),
        ]);
    }

    /**
     * Store a new profile.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'user_name' => ['required', 'string', 'max:255'],
            'user_email' => ['required', 'email', 'max:255'],
            'default_branch' => ['nullable', 'string', 'max:255'],
            'ssh_key_path' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        if ($user === null) {
            abort(401);
        }

        $profile = $this->gitService->createProfile($user->id, $validated);

        return response()->json([
            'profile' => $profile,
        ]);
    }

    /**
     * Update a profile.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'user_name' => ['required', 'string', 'max:255'],
            'user_email' => ['required', 'email', 'max:255'],
            'default_branch' => ['nullable', 'string', 'max:255'],
            'ssh_key_path' => ['nullable', 'string', 'max:255'],
        ]);

        $this->gitService->updateProfile($id, $validated);

        return response()->json([
            'success' => true,
        ]);
    }

    /**
     * Delete a profile.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->gitService->deleteProfile($id);

        return response()->json([
            'success' => true,
        ]);
    }

    /**
     * Activate a profile.
     */
    public function activate(Request $request, int $id): JsonResponse
    {
        $this->gitService->setActiveProfile($id);

        return response()->json([
            'success' => true,
        ]);
    }
}
