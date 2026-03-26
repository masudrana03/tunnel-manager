<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\MysqlServiceInterface;
use App\Http\Requests\Mysql\MysqlQueryRequest;
use Exception;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

final class MysqlQueryController extends Controller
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

        return Inertia::render('mysql/query', [
            'databases' => $databases,
        ]);
    }

    public function run(MysqlQueryRequest $request): JsonResponse
    {
        $data = $request->validated();
        $database = $data['database'] ?? '';
        $sql = $data['sql'];

        try {
            $result = $this->mysql->runQuery($database, $sql);

            return response()->json([
                'columns' => $result['columns'],
                'rows' => $result['rows'],
                'affected' => $result['affected'],
                'time' => $result['time'],
                'error' => null,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'columns' => [],
                'rows' => [],
                'affected' => 0,
                'time' => 0,
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
