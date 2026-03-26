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

final class NodePackageControllerTest extends TestCase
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

    public function test_index_renders_packages_page(): void
    {
        $user = User::factory()->create();

        $this->mock(NodeServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('getDefaultPackageManager')->andReturn('npm');
            $mock->shouldReceive('isYarnInstalled')->andReturn(false);
            $mock->shouldReceive('listGlobalPackages')->with('npm')->andReturn([
                ['name' => 'typescript', 'version' => '5.3.3'],
            ]);
        });

        $this->actingAs($user)
            ->get('/node/packages')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('node/packages')
                ->has('npmPackages', 1)
                ->has('yarnPackages', 0)
                ->where('defaultManager', 'npm')
            );
    }

    public function test_store_installs_package(): void
    {
        $user = User::factory()->create();

        $this->mock(NodeServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('installGlobalPackage')->with('typescript', 'npm')->once();
        });

        $this->actingAs($user)
            ->postJson('/node/packages', ['package' => 'typescript', 'manager' => 'npm'])
            ->assertOk()
            ->assertJson(['message' => 'typescript installed successfully.']);
    }

    public function test_destroy_uninstalls_package(): void
    {
        $user = User::factory()->create();

        $this->mock(NodeServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('uninstallGlobalPackage')->with('typescript', 'npm')->once();
        });

        $this->actingAs($user)
            ->deleteJson('/node/packages/typescript?manager=npm')
            ->assertOk()
            ->assertJson(['message' => 'typescript uninstalled successfully.']);
    }

    public function test_store_validates_manager(): void
    {
        $user = User::factory()->create();

        $this->mock(NodeServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
        });

        $this->actingAs($user)
            ->postJson('/node/packages', ['package' => 'typescript', 'manager' => 'bun'])
            ->assertUnprocessable();
    }

    public function test_store_validates_package_required(): void
    {
        $user = User::factory()->create();

        $this->mock(NodeServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
        });

        $this->actingAs($user)
            ->postJson('/node/packages', ['package' => '', 'manager' => 'npm'])
            ->assertUnprocessable();
    }
}
