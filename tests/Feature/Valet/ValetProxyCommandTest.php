<?php

declare(strict_types=1);

namespace Tests\Feature\Valet;

use App\Contracts\ValetProxyCommandServiceInterface;
use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ValetProxyCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        AppSetting::setValue('setup_complete', 'true');
    }

    public function test_terminal_index_renders(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/valet/terminal')
            ->assertOk();
    }

    public function test_composer_command_runs(): void
    {
        $mock = $this->createMock(ValetProxyCommandServiceInterface::class);
        $mock->method('runComposer')->willReturn([
            'output' => 'Loading composer repositories...',
            'exitCode' => 0,
            'success' => true,
        ]);

        $this->app->instance(ValetProxyCommandServiceInterface::class, $mock);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/valet/terminal/composer', [
                'args' => ['install'],
                'cwd' => '/tmp',
            ])
            ->assertOk()
            ->assertJsonStructure(['output', 'exitCode', 'success']);
    }

    public function test_php_command_runs(): void
    {
        $mock = $this->createMock(ValetProxyCommandServiceInterface::class);
        $mock->method('runPhp')->willReturn([
            'output' => 'PHP 8.3.0',
            'exitCode' => 0,
            'success' => true,
        ]);

        $this->app->instance(ValetProxyCommandServiceInterface::class, $mock);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/valet/terminal/php', [
                'args' => ['--version'],
            ])
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_artisan_command_runs(): void
    {
        $mock = $this->createMock(ValetProxyCommandServiceInterface::class);
        $mock->method('runArtisan')->willReturn([
            'output' => 'Nothing to migrate.',
            'exitCode' => 0,
            'success' => true,
        ]);

        $this->app->instance(ValetProxyCommandServiceInterface::class, $mock);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/valet/terminal/artisan', [
                'args' => ['migrate'],
                'cwd' => '/tmp',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_composer_validates_args_are_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/valet/terminal/composer', [])
            ->assertUnprocessable();
    }

    public function test_php_validates_args_are_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/valet/terminal/php', [])
            ->assertUnprocessable();
    }

    public function test_artisan_validates_args_are_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/valet/terminal/artisan', [])
            ->assertUnprocessable();
    }
}
