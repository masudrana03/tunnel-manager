<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\MysqlServiceInterface;
use App\Http\Requests\Mysql\CreateMysqlUserRequest;
use App\Http\Requests\Mysql\MysqlGrantRequest;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class MysqlUserController extends Controller
{
    public function __construct(
        private readonly MysqlServiceInterface $mysql,
    ) {}

    public function index(): Response
    {
        try {
            $users = $this->mysql->listUsers();
        } catch (Exception) {
            $users = [];
        }

        try {
            $databases = $this->mysql->listDatabases();
        } catch (Exception) {
            $databases = [];
        }

        return Inertia::render('mysql/users', [
            'users' => $users,
            'databases' => $databases,
        ]);
    }

    public function store(CreateMysqlUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $this->mysql->createUser($data['username'], $data['host'], $data['password']);

            return redirect()->back()->with('success', 'User created successfully.');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['user' => $e->getMessage()]);
        }
    }

    public function destroy(string $username, string $host): JsonResponse
    {
        abort_unless(preg_match('/^[a-zA-Z0-9_.%-]+$/', $username), 422, 'Invalid username');
        abort_unless(preg_match('/^[a-zA-Z0-9_.%-]+$/', $host), 422, 'Invalid host');

        try {
            $this->mysql->dropUser($username, $host);

            return response()->json(['message' => 'User dropped successfully.']);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function grants(string $username, string $host): JsonResponse
    {
        abort_unless(preg_match('/^[a-zA-Z0-9_.%-]+$/', $username), 422, 'Invalid username');
        abort_unless(preg_match('/^[a-zA-Z0-9_.%-]+$/', $host), 422, 'Invalid host');

        try {
            $grants = $this->mysql->showGrants($username, $host);

            return response()->json(['grants' => $grants]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function grant(MysqlGrantRequest $request, string $username, string $host): JsonResponse
    {
        abort_unless(preg_match('/^[a-zA-Z0-9_.%-]+$/', $username), 422, 'Invalid username');
        abort_unless(preg_match('/^[a-zA-Z0-9_.%-]+$/', $host), 422, 'Invalid host');

        $data = $request->validated();
        $privileges = implode(', ', $data['privileges']);
        $table = $data['table'] ?? '*';

        try {
            $this->mysql->grantPrivileges($privileges, $data['database'], $table, $username, $host);

            return response()->json(['message' => 'Privileges granted.']);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function revoke(MysqlGrantRequest $request, string $username, string $host): JsonResponse
    {
        abort_unless(preg_match('/^[a-zA-Z0-9_.%-]+$/', $username), 422, 'Invalid username');
        abort_unless(preg_match('/^[a-zA-Z0-9_.%-]+$/', $host), 422, 'Invalid host');

        $data = $request->validated();
        $privileges = implode(', ', $data['privileges']);
        $table = $data['table'] ?? '*';

        try {
            $this->mysql->revokePrivileges($privileges, $data['database'], $table, $username, $host);

            return response()->json(['message' => 'Privileges revoked.']);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
