<?php

declare(strict_types=1);

namespace Tests\Feature\Valet;

use App\Contracts\ValetServiceInterface;
use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

final class ValetUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        AppSetting::setValue('setup_complete', 'true');
    }

    public function test_check_update_returns_version_info(): void
    {
        $mock = $this->createMock(ValetServiceInterface::class);
        $mock->method('getVersion')->willReturn('2.0.1');
        $mock->method('getLatestVersion')->willReturn('2.0.1');
        $mock->method('isLatest')->willReturn(true);

        $this->app->instance(ValetServiceInterface::class, $mock);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/valet/check-update')
            ->assertOk()
            ->assertJsonStructure(['current', 'latest', 'isLatest'])
            ->assertJson(['isLatest' => true]);
    }

    public function test_check_update_shows_update_available_when_not_latest(): void
    {
        $mock = $this->createMock(ValetServiceInterface::class);
        $mock->method('getVersion')->willReturn('2.0.0');
        $mock->method('getLatestVersion')->willReturn('2.1.0');
        $mock->method('isLatest')->willReturn(false);

        $this->app->instance(ValetServiceInterface::class, $mock);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/valet/check-update')
            ->assertOk()
            ->assertJson([
                'current' => '2.0.0',
                'latest' => '2.1.0',
                'isLatest' => false,
            ]);
    }

    public function test_check_update_handles_null_latest_version(): void
    {
        $mock = $this->createMock(ValetServiceInterface::class);
        $mock->method('getVersion')->willReturn('2.0.1');
        $mock->method('getLatestVersion')->willReturn(null);
        $mock->method('isLatest')->willReturn(true);

        $this->app->instance(ValetServiceInterface::class, $mock);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/valet/check-update')
            ->assertOk()
            ->assertJson([
                'current' => '2.0.1',
                'latest' => null,
                'isLatest' => true,
            ]);
    }

    public function test_update_endpoint_returns_success(): void
    {
        $mock = $this->createMock(ValetServiceInterface::class);
        $mock->expects($this->once())->method('update');

        $this->app->instance(ValetServiceInterface::class, $mock);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/valet/update')
            ->assertOk()
            ->assertJsonStructure(['message']);
    }

    public function test_update_endpoint_returns_error_on_failure(): void
    {
        $mock = $this->createMock(ValetServiceInterface::class);
        $mock->method('update')->willThrowException(new RuntimeException('Update failed'));

        $this->app->instance(ValetServiceInterface::class, $mock);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/valet/update')
            ->assertStatus(500)
            ->assertJsonStructure(['error']);
    }

    public function test_check_update_returns_error_on_failure(): void
    {
        $mock = $this->createMock(ValetServiceInterface::class);
        $mock->method('getVersion')->willThrowException(new RuntimeException('Valet not found'));

        $this->app->instance(ValetServiceInterface::class, $mock);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/valet/check-update')
            ->assertStatus(500)
            ->assertJsonStructure(['error']);
    }
}
