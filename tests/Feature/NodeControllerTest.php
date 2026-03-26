<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\CloudflaredServiceInterface;
use App\Contracts\MysqlServiceInterface;
use App\Contracts\NodeServiceInterface;
use App\Contracts\PhpVersionServiceInterface;
use App\Contracts\ValetServiceInterface;
use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class NodeControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        AppSetting::setValue('setup_complete', 'true');

        $this->mock(CloudflaredServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(false);
        });

        $this->mock(MysqlServiceInterface::class, function ($mock): void {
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

        $this->mock(NodeServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('isNvmInstalled')->andReturn(true);
            $mock->shouldReceive('getNvmVersion')->andReturn('0.39.7');
            $mock->shouldReceive('getNodeVersion')->andReturn('20.11.0');
            $mock->shouldReceive('getNpmVersion')->andReturn('10.2.4');
            $mock->shouldReceive('isYarnInstalled')->andReturn(false);
        });

        $this->actingAs($user)
            ->get('/node')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('node/overview')
                ->where('installed', true)
                ->where('nvmInstalled', true)
                ->where('nodeVersion', '20.11.0')
                ->where('npmVersion', '10.2.4')
                ->where('yarnInstalled', false)
            );
    }

    public function test_index_when_not_installed(): void
    {
        $user = User::factory()->create();

        $this->mock(NodeServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(false);
            $mock->shouldReceive('isNvmInstalled')->andReturn(false);
            $mock->shouldReceive('isYarnInstalled')->andReturn(false);
        });

        $this->actingAs($user)
            ->get('/node')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('node/overview')
                ->where('installed', false)
                ->where('nvmInstalled', false)
            );
    }

    public function test_settings_renders_settings_page(): void
    {
        $user = User::factory()->create();

        $this->mock(NodeServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('getDefaultPackageManager')->andReturn('npm');
            $mock->shouldReceive('isYarnInstalled')->andReturn(false);
        });

        $this->actingAs($user)
            ->get('/node/settings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('node/settings')
                ->where('defaultPackageManager', 'npm')
                ->where('yarnInstalled', false)
            );
    }

    public function test_update_settings_saves_package_manager(): void
    {
        $user = User::factory()->create();

        $this->mock(NodeServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('setDefaultPackageManager')->with('yarn')->once();
        });

        $this->actingAs($user)
            ->post('/node/settings', ['manager' => 'yarn'])
            ->assertRedirect();
    }

    public function test_update_settings_validates_manager(): void
    {
        $user = User::factory()->create();

        $this->mock(NodeServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
        });

        $this->actingAs($user)
            ->postJson('/node/settings', ['manager' => 'bun'])
            ->assertUnprocessable();
    }

    public function test_guest_is_redirected(): void
    {
        $this->get('/node')->assertRedirect('/login');
    }
}
