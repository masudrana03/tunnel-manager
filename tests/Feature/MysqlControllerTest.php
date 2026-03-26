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

final class MysqlControllerTest extends TestCase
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

    public function test_index_renders_overview_page(): void
    {
        $user = User::factory()->create();

        $this->mock(MysqlServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('getServiceStatus')->andReturn('running');
            $mock->shouldReceive('getVersion')->andReturn('8.0.32');
        });

        $this->actingAs($user)
            ->get('/mysql')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('mysql/overview')
                ->has('installed')
                ->has('status')
                ->has('version')
            );
    }

    public function test_index_when_not_installed(): void
    {
        $user = User::factory()->create();

        $this->mock(MysqlServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(false);
        });

        $this->actingAs($user)
            ->get('/mysql')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('mysql/overview')
                ->where('installed', false)
            );
    }

    public function test_start_service_redirects_back(): void
    {
        $user = User::factory()->create();

        $this->mock(MysqlServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('startService')->once();
        });

        $this->actingAs($user)
            ->post('/mysql/service/start')
            ->assertRedirect();
    }

    public function test_stop_service_redirects_back(): void
    {
        $user = User::factory()->create();

        $this->mock(MysqlServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('stopService')->once();
        });

        $this->actingAs($user)
            ->post('/mysql/service/stop')
            ->assertRedirect();
    }

    public function test_test_connection_returns_json(): void
    {
        $user = User::factory()->create();

        $this->mock(MysqlServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('testConnection')
                ->with('127.0.0.1', 3306, 'root', '')
                ->andReturn(true);
        });

        $this->actingAs($user)
            ->postJson('/mysql/settings/test', [
                'host' => '127.0.0.1',
                'port' => 3306,
                'username' => 'root',
                'password' => '',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_update_settings_saves_connection(): void
    {
        $user = User::factory()->create();

        $this->mock(MysqlServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
        });

        $this->actingAs($user)
            ->put('/mysql/settings', [
                'host' => '127.0.0.1',
                'port' => 3306,
                'username' => 'root',
                'password' => 'secret',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('mysql_connections', [
            'host' => '127.0.0.1',
            'port' => 3306,
            'username' => 'root',
        ]);
    }

    public function test_guest_is_redirected(): void
    {
        $this->get('/mysql')->assertRedirect('/login');
    }
}
