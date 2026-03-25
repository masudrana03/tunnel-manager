<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\ValetDatabaseServiceInterface;
use App\Http\Requests\CreateDatabaseRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class ValetDatabaseController
{
    public function __construct(
        private readonly ValetDatabaseServiceInterface $databaseService,
    ) {}

    public function index(): Response
    {
        $configured = $this->databaseService->isDatabaseConfigured();

        $databases = [];
        if ($configured) {
            try {
                $databases = $this->databaseService->listDatabases();
            } catch (RuntimeException) {
                $databases = [];
            }
        }

        return Inertia::render('valet/databases', [
            'databases' => $databases,
            'configured' => $configured,
        ]);
    }

    public function create(CreateDatabaseRequest $request): JsonResponse
    {
        try {
            $this->databaseService->createDatabase($request->validated()['name']);

            return response()->json(['message' => 'Database created successfully']);
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function drop(Request $request): JsonResponse
    {
        $name = $request->input('name');

        if (! is_string($name) || $name === '') {
            return response()->json(['error' => 'Database name is required'], 422);
        }

        try {
            $this->databaseService->dropDatabase($name);

            return response()->json(['message' => 'Database dropped successfully']);
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function export(string $name): BinaryFileResponse|JsonResponse
    {
        try {
            $path = $this->databaseService->exportDatabase($name);

            return response()->download($path, $name.'.sql')->deleteFileAfterSend();
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:sql,txt'],
            'database' => ['nullable', 'string', 'max:64'],
        ]);

        /** @var \Illuminate\Http\UploadedFile $file */
        $file = $request->file('file');
        $path = $file->getPathname();
        $database = $request->input('database');

        try {
            $this->databaseService->importDatabase($path, is_string($database) ? $database : null);

            return response()->json(['message' => 'Database imported successfully']);
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function reset(Request $request): JsonResponse
    {
        $name = $request->input('name');

        if (! is_string($name) || $name === '') {
            return response()->json(['error' => 'Database name is required'], 422);
        }

        try {
            $this->databaseService->resetDatabase($name);

            return response()->json(['message' => 'Database reset successfully']);
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
