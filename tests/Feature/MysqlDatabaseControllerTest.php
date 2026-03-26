<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\CloudflaredServiceInterface;
use App\Contracts\MysqlServiceInterface;
use App\Contracts\PhpVersionServiceInterface;
use App\Contracts\ValetServiceInterface;
use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class MysqlDatabaseControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        AppSetting::setValue('setup_complete', 'true');

        $this->mock(CloudflaredServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(false);
        });

        $this->mock(ValetServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(false);
        });

        $this->mock(PhpVersionServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('getInstalledVersions')->andReturn([]);
            $mock->shouldReceive('getComposerVersion')->andReturn('Unknown');
        });
    }

    public function test_index_renders_databases_page(): void
    {
        $user = User::factory()->create();

        $this->mock(MysqlServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('listDatabases')->andReturn([
                ['name' => 'mydb', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'],
            ]);
        });

        $this->actingAs($user)
            ->get('/mysql/databases')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('mysql/databases')
                ->has('databases', 1)
            );
    }

    public function test_store_creates_database(): void
    {
        $user = User::factory()->create();

        $this->mock(MysqlServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('createDatabase')
                ->with('testdb', 'utf8mb4', 'utf8mb4_unicode_ci')
                ->once();
        });

        $this->actingAs($user)
            ->postJson('/mysql/databases', [
                'name' => 'testdb',
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
            ])
            ->assertOk()
            ->assertJson(['message' => 'Database created successfully.']);
    }

    public function test_destroy_drops_database(): void
    {
        $user = User::factory()->create();

        $this->mock(MysqlServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('dropDatabase')->with('testdb')->once();
        });

        $this->actingAs($user)
            ->deleteJson('/mysql/databases/testdb')
            ->assertOk()
            ->assertJson(['message' => 'Database dropped successfully.']);
    }

    public function test_tables_renders_tables_page(): void
    {
        $user = User::factory()->create();

        $this->mock(MysqlServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('listTables')->with('testdb')->andReturn([
                ['name' => 'users', 'engine' => 'InnoDB', 'rows' => 5, 'size' => '0.01 MB', 'comment' => ''],
            ]);
        });

        $this->actingAs($user)
            ->get('/mysql/databases/testdb/tables')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('mysql/tables')
                ->where('database', 'testdb')
                ->has('tables', 1)
            );
    }

    public function test_store_validates_name(): void
    {
        $user = User::factory()->create();

        $this->mock(MysqlServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
        });

        $this->actingAs($user)
            ->postJson('/mysql/databases', ['name' => 'invalid name!'])
            ->assertUnprocessable();
    }
}
