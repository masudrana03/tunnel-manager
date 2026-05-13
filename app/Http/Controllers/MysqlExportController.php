<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\MysqlServiceInterface;
use App\Http\Requests\Mysql\MysqlImportRequest;
use Exception;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class MysqlExportController extends Controller
{
    public function __construct(
        private readonly MysqlServiceInterface $mysql,
    ) {}

    public function index(): Response
    {
        try {
            $databases = $this->mysql->listDatabases();
        } catch (Exception) {
            $databases = [];
        }

        return Inertia::render('mysql/import-export', [
            'databases' => $databases,
        ]);
    }

    public function export(string $name): BinaryFileResponse|JsonResponse
    {
        abort_unless(preg_match('/^[a-zA-Z0-9_-]+$/', $name), 422, 'Invalid database name');

        try {
            $path = $this->mysql->exportDatabase($name);

            return response()->download($path, $name.'.sql')->deleteFileAfterSend();
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function import(MysqlImportRequest $request): JsonResponse
    {
        $data = $request->validated();

        /** @var \Illuminate\Http\UploadedFile $file */
        $file = $request->file('file');
        $filePath = $file->getRealPath();

        if ($filePath === false) {
            return response()->json(['error' => 'Could not read uploaded file.'], 422);
        }

        try {
            $this->mysql->importDatabase($filePath, $data['database']);

            return response()->json(['message' => 'Database imported successfully.']);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
