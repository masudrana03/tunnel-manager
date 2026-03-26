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
use RuntimeException;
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

    public function test_switched_version_is_current_on_next_page_load(): void
    {
        $user = User::factory()->create();

        $this->mock(NodeServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('setDefaultVersion')->with('18.19.0')->once();
            $mock->shouldReceive('isNvmInstalled')->andReturn(true);
            // After switching, 18.19.0 is current and 20.11.0 is no longer current
            $mock->shouldReceive('getInstalledVersions')->andReturn([
                ['version' => '20.11.0', 'current' => false, 'lts' => false],
                ['version' => '18.19.0', 'current' => true, 'lts' => false],
            ]);
        });

        $this->actingAs($user)
            ->post('/node/versions/default', ['version' => '18.19.0'])
            ->assertRedirect();

        $this->actingAs($user)
            ->get('/node/versions')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('node/versions')
                ->where('versions.0.version', '20.11.0')
                ->where('versions.0.current', false)
                ->where('versions.1.version', '18.19.0')
                ->where('versions.1.current', true)
            );
    }

    public function test_only_one_version_is_current_after_switch(): void
    {
        $user = User::factory()->create();

        $this->mock(NodeServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('setDefaultVersion')->with('20.11.0')->once();
            $mock->shouldReceive('isNvmInstalled')->andReturn(true);
            $mock->shouldReceive('getInstalledVersions')->andReturn([
                ['version' => '20.11.0', 'current' => true, 'lts' => false],
                ['version' => '18.19.0', 'current' => false, 'lts' => false],
                ['version' => '16.20.0', 'current' => false, 'lts' => false],
            ]);
        });

        $this->actingAs($user)
            ->post('/node/versions/default', ['version' => '20.11.0'])
            ->assertRedirect();

        $this->actingAs($user)
            ->get('/node/versions')
            ->assertInertia(function ($page): void {
                $versions = $page->toArray()['props']['versions'];
                $currentCount = count(array_filter($versions, fn ($v) => $v['current'] === true));
                $this->assertSame(1, $currentCount, 'Exactly one version must be current after a switch');
            });
    }

    public function test_set_default_fails_when_service_throws(): void
    {
        $user = User::factory()->create();

        $this->mock(NodeServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
            $mock->shouldReceive('setDefaultVersion')
                ->with('18.19.0')
                ->once()
                ->andThrow(new RuntimeException('nvm: version 18.19.0 not installed'));
        });

        $this->actingAs($user)
            ->post('/node/versions/default', ['version' => '18.19.0'])
            ->assertRedirect()
            ->assertSessionHasErrors('version');
    }

    public function test_set_default_rejects_empty_version(): void
    {
        $user = User::factory()->create();

        $this->mock(NodeServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
        });

        $this->actingAs($user)
            ->postJson('/node/versions/default', ['version' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('version');
    }

    public function test_set_default_rejects_version_with_special_chars(): void
    {
        $user = User::factory()->create();

        $this->mock(NodeServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
        });

        $this->actingAs($user)
            ->postJson('/node/versions/default', ['version' => '20; rm -rf /'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('version');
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
