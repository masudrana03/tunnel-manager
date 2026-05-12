<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use App\Contracts\MysqlServiceInterface;
use App\Models\MysqlConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class MysqlServiceTest extends TestCase
{
    use RefreshDatabase;

    private MysqlServiceInterface $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = $this->app->make(MysqlServiceInterface::class);
    }

    public function test_is_database_configured_returns_false_when_no_connection(): void
    {
        // No MysqlConnection seeded
        $result = $this->service->isDatabaseConfigured();

        $this->assertFalse($result);
    }

    public function test_reset_database_drops_and_recreates(): void
    {
        // Create a test connection
        MysqlConnection::create([
            'name' => 'Test',
            'host' => '127.0.0.1',
            'port' => 3306,
            'username' => 'root',
            'password' => '',
            'is_default' => true,
        ]);

        // Create a test database first
        $testDb = 'tm_test_reset_'.time();
        $this->service->createDatabase($testDb);

        // Verify it exists
        $databases = $this->service->listDatabases();
        $names = array_map(fn ($db) => $db['name'], $databases);
        $this->assertContains($testDb, $names);

        // Reset it
        $this->service->resetDatabase($testDb);

        // Should still exist (dropped + recreated)
        $databasesAfter = $this->service->listDatabases();
        $namesAfter = array_map(fn ($db) => $db['name'], $databasesAfter);
        $this->assertContains($testDb, $namesAfter);

        // Cleanup
        $this->service->dropDatabase($testDb);
    }
}
