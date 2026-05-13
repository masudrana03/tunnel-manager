<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\MysqlServiceInterface;
use App\Http\Requests\Mysql\CreateMysqlDatabaseRequest;
use Exception;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

final class MysqlDatabaseController extends Controller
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

        return Inertia::render('mysql/databases', [
            'databases' => $databases,
        ]);
    }

    public function store(CreateMysqlDatabaseRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            $this->mysql->createDatabase(
                $data['name'],
                $data['charset'] ?? 'utf8mb4',
                $data['collation'] ?? 'utf8mb4_unicode_ci',
            );

            return response()->json(['message' => 'Database created successfully.']);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function destroy(string $name): JsonResponse
    {
        abort_unless(preg_match('/^[a-zA-Z0-9_-]+$/', $name), 422, 'Invalid database name');

        try {
            $this->mysql->dropDatabase($name);

            return response()->json(['message' => 'Database dropped successfully.']);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function tables(string $database): Response
    {
        abort_unless(preg_match('/^[a-zA-Z0-9_-]+$/', $database), 422, 'Invalid database name');

        try {
            $tables = $this->mysql->listTables($database);
        } catch (Exception) {
            $tables = [];
        }

        return Inertia::render('mysql/tables', [
            'database' => $database,
            'tables' => $tables,
        ]);
    }
}
