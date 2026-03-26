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

final class NodeVersionControllerTest extends TestCase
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

    public function test_index_renders_versions_page(): void
    {
        $user = User::factory()->create();

        $this->mock(NodeServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('isNvmInstalled')->andReturn(true);
            $mock->shouldReceive('getInstalledVersions')->andReturn([
                ['version' => '20.11.0', 'current' => true, 'lts' => false],
                ['version' => '18.19.0', 'current' => false, 'lts' => false],
            ]);
        });

        $this->actingAs($user)
            ->get('/node/versions')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('node/versions')
                ->has('versions', 2)
                ->where('nvmInstalled', true)
            );
    }

    public function test_install_redirects_back(): void
    {
        $user = User::factory()->create();

        $this->mock(NodeServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('installVersion')->with('20')->once();
        });

        $this->actingAs($user)
            ->post('/node/versions', ['version' => '20'])
            ->assertRedirect();
    }

    public function test_set_default_redirects_back(): void
    {
        $user = User::factory()->create();

        $this->mock(NodeServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('setDefaultVersion')->with('18.19.0')->once();
        });

        $this->actingAs($user)
            ->post('/node/versions/default', ['version' => '18.19.0'])
            ->assertRedirect();
    }

    public function test_destroy_returns_json(): void
    {
        $user = User::factory()->create();

        $this->mock(NodeServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('uninstallVersion')->with('18.19.0')->once();
        });

        $this->actingAs($user)
            ->deleteJson('/node/versions/18.19.0')
            ->assertOk()
            ->assertJson(['message' => 'Node 18.19.0 uninstalled successfully.']);
    }

    public function test_install_validates_version(): void
    {
        $user = User::factory()->create();

        $this->mock(NodeServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
        });

        $this->actingAs($user)
            ->postJson('/node/versions', ['version' => 'invalid version!'])
            ->assertUnprocessable();
    }
}
