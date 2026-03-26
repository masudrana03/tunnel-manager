<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\MysqlServiceInterface;
use App\Http\Requests\Mysql\StoreMysqlConnectionRequest;
use App\Models\MysqlConnection;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class MysqlController extends Controller
{
    public function __construct(
        private readonly MysqlServiceInterface $mysql,
    ) {}

    public function index(): Response
    {
        $conn = MysqlConnection::getDefault();

        return Inertia::render('mysql/overview', [
            'installed' => $this->mysql->isInstalled(),
            'status' => $this->mysql->isInstalled() ? $this->mysql->getServiceStatus() : 'unknown',
            'version' => $this->mysql->isInstalled() ? $this->mysql->getVersion() : null,
            'connection' => $conn ? [
                'host' => $conn->host,
                'port' => $conn->port,
                'username' => $conn->username,
            ] : null,
        ]);
    }

    public function startService(): RedirectResponse
    {
        try {
            $this->mysql->startService();

            return redirect()->back()->with('success', 'MySQL service started.');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['service' => $e->getMessage()]);
        }
    }

    public function stopService(): RedirectResponse
    {
        try {
            $this->mysql->stopService();

            return redirect()->back()->with('success', 'MySQL service stopped.');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['service' => $e->getMessage()]);
        }
    }

    public function restartService(): RedirectResponse
    {
        try {
            $this->mysql->restartService();

            return redirect()->back()->with('success', 'MySQL service restarted.');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['service' => $e->getMessage()]);
        }
    }

    public function settings(): Response
    {
        $conn = MysqlConnection::getDefault();

        return Inertia::render('mysql/settings', [
            'connection' => $conn ? [
                'host' => $conn->host,
                'port' => $conn->port,
                'username' => $conn->username,
            ] : null,
        ]);
    }

    public function updateSettings(StoreMysqlConnectionRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $conn = MysqlConnection::getDefault() ?? new MysqlConnection();
        $conn->fill([
            'host' => $data['host'],
            'port' => (int) $data['port'],
            'username' => $data['username'],
            'password' => $data['password'] ?? '',
        ]);
        $conn->save();

        return redirect()->back()->with('success', 'Connection settings saved.');
    }

    public function testConnection(StoreMysqlConnectionRequest $request): JsonResponse
    {
        $data = $request->validated();

        $success = $this->mysql->testConnection(
            $data['host'],
            (int) $data['port'],
            $data['username'],
            $data['password'] ?? '',
        );

        return response()->json(['success' => $success]);
    }
}
