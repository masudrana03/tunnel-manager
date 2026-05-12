<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\ValetProxyCommandServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SupraProxyCommandController extends Controller
{
    public function __construct(
        private readonly ValetProxyCommandServiceInterface $commandService,
    ) {}

    /**
     * Render the terminal page.
     */
    public function index(): Response
    {
        return Inertia::render('supra/terminal');
    }

    /**
     * Run a valet composer command.
     */
    public function composer(Request $request): JsonResponse
    {
        $request->validate([
            'args' => ['required', 'array'],
            'args.*' => ['required', 'string'],
            'cwd' => ['nullable', 'string'],
        ]);

        /** @var array<int, string> $args */
        $args = $request->input('args', []);
        $cwd = $request->input('cwd', getcwd() ?: '/tmp');

        if (! is_string($cwd)) {
            $cwd = '/tmp';
        }

        $result = $this->commandService->runComposer($args, $cwd);

        return response()->json($result);
    }

    /**
     * Run a valet php command.
     */
    public function php(Request $request): JsonResponse
    {
        $request->validate([
            'args' => ['required', 'array'],
            'args.*' => ['required', 'string'],
            'cwd' => ['nullable', 'string'],
        ]);

        /** @var array<int, string> $args */
        $args = $request->input('args', []);
        $cwd = $request->input('cwd', getcwd() ?: '/tmp');

        if (! is_string($cwd)) {
            $cwd = '/tmp';
        }

        $result = $this->commandService->runPhp($args, $cwd);

        return response()->json($result);
    }

    /**
     * Run a valet php artisan command.
     */
    public function artisan(Request $request): JsonResponse
    {
        $request->validate([
            'args' => ['required', 'array'],
            'args.*' => ['required', 'string'],
            'cwd' => ['nullable', 'string'],
        ]);

        /** @var array<int, string> $args */
        $args = $request->input('args', []);
        $cwd = $request->input('cwd', getcwd() ?: '/tmp');

        if (! is_string($cwd)) {
            $cwd = '/tmp';
        }

        $result = $this->commandService->runArtisan($args, $cwd);

        return response()->json($result);
    }
}
