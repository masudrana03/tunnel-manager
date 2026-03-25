<?php

declare(strict_types=1);

namespace Tests\Feature\Valet;

use App\Contracts\ValetServiceInterface;
use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ValetDriverDetectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        AppSetting::setValue('setup_complete', 'true');
    }

    public function test_driver_info_endpoint_returns_json(): void
    {
        $user = User::factory()->create();

        $mock = $this->createMock(ValetServiceInterface::class);
        $mock->method('getDriverInfo')->willReturn([
            'driver' => 'LaravelValetDriver',
            'php' => '/usr/bin/php8.3',
            'phpVersion' => '8.3.0',
            'nginxVersion' => '1.24.0',
        ]);

        $this->app->instance(ValetServiceInterface::class, $mock);

        $response = $this->actingAs($user)->getJson('/valet/driver-info');

        $response->assertOk()
            ->assertJsonStructure(['driver', 'php', 'phpVersion', 'nginxVersion']);
    }

    public function test_driver_info_returns_expected_values(): void
    {
        $user = User::factory()->create();

        $mock = $this->createMock(ValetServiceInterface::class);
        $mock->method('getDriverInfo')->willReturn([
            'driver' => 'LaravelValetDriver',
            'php' => '/usr/bin/php8.3',
            'phpVersion' => '8.3.0',
            'nginxVersion' => '1.24.0',
        ]);

        $this->app->instance(ValetServiceInterface::class, $mock);

        $response = $this->actingAs($user)->getJson('/valet/driver-info');

        $response->assertOk()
            ->assertJson([
                'driver' => 'LaravelValetDriver',
                'php' => '/usr/bin/php8.3',
                'phpVersion' => '8.3.0',
                'nginxVersion' => '1.24.0',
            ]);
    }
}
