<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\CloudflaredServiceInterface;
use App\Contracts\PhpVersionServiceInterface;
use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AppControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        AppSetting::setValue('setup_complete', 'true');

        $this->mock(CloudflaredServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true);
        });

        $this->mock(PhpVersionServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('getInstalledVersions')->andReturn(['8.3']);
            $mock->shouldReceive('getComposerVersion')->andReturn('2.7.0');
        });
    }

    public function test_guest_cannot_access_apps(): void
    {
        $response = $this->get(route('apps.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_apps_index_renders_inertia_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('apps.index'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('apps/index'));
    }

    public function test_apps_index_contains_known_apps(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('apps.index'));

        $response->assertInertia(fn ($page) => $page
            ->component('apps/index')
            ->has('apps', 5)
            ->where('apps.0.key', 'cloudflared')
            ->where('apps.1.key', 'php')
            ->where('apps.2.key', 'composer')
            ->where('apps.3.key', 'mysql')
            ->where('apps.4.key', 'nvm')
        );
    }

    public function test_install_returns_queued_for_valid_app(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('apps.install', 'mysql'));

        $response->assertOk();
        $response->assertJson(['status' => 'queued']);
    }

    public function test_install_returns_404_for_unknown_app(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('apps.install', 'unknown'));

        $response->assertNotFound();
    }
}
