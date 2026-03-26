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
use RuntimeException;
use Tests\TestCase;

final class MysqlQueryControllerTest extends TestCase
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

    public function test_index_renders_query_page(): void
    {
        $user = User::factory()->create();

        $this->mock(MysqlServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('listDatabases')->andReturn([
                ['name' => 'mydb', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'],
            ]);
        });

        $this->actingAs($user)
            ->get('/mysql/query')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('mysql/query')
                ->has('databases')
            );
    }

    public function test_run_returns_query_result(): void
    {
        $user = User::factory()->create();

        $this->mock(MysqlServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('runQuery')
                ->with('mydb', 'SELECT 1')
                ->andReturn([
                    'columns' => ['1'],
                    'rows' => [['1' => '1']],
                    'affected' => 1,
                    'time' => 0.001,
                ]);
        });

        $this->actingAs($user)
            ->postJson('/mysql/query', [
                'database' => 'mydb',
                'sql' => 'SELECT 1',
            ])
            ->assertOk()
            ->assertJsonStructure(['columns', 'rows', 'affected', 'time', 'error']);
    }

    public function test_run_returns_error_on_query_failure(): void
    {
        $user = User::factory()->create();

        $this->mock(MysqlServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('runQuery')
                ->andThrow(new RuntimeException('Table does not exist'));
        });

        $this->actingAs($user)
            ->postJson('/mysql/query', [
                'database' => 'mydb',
                'sql' => 'SELECT * FROM nonexistent',
            ])
            ->assertStatus(500)
            ->assertJson(['error' => 'Table does not exist']);
    }

    public function test_run_requires_sql(): void
    {
        $user = User::factory()->create();

        $this->mock(MysqlServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
        });

        $this->actingAs($user)
            ->postJson('/mysql/query', ['database' => 'mydb', 'sql' => ''])
            ->assertUnprocessable();
    }
}
