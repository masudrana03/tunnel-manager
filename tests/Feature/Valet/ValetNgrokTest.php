<?php

declare(strict_types=1);

namespace Tests\Feature\Valet;

use App\Contracts\ValetNgrokServiceInterface;
use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ValetNgrokTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        AppSetting::setValue('setup_complete', 'true');
    }

    public function test_share_index_renders(): void
    {
        $mock = $this->createMock(ValetNgrokServiceInterface::class);
        $mock->method('isSharing')->willReturn(false);
        $mock->method('isNgrokInstalled')->willReturn(true);

        $this->app->instance(ValetNgrokServiceInterface::class, $mock);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/valet/share')
            ->assertOk();
    }

    public function test_status_endpoint(): void
    {
        $mock = $this->createMock(ValetNgrokServiceInterface::class);
        $mock->method('isSharing')->willReturn(false);
        $mock->method('isNgrokInstalled')->willReturn(true);

        $this->app->instance(ValetNgrokServiceInterface::class, $mock);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/valet/share/status')
            ->assertOk()
            ->assertJsonStructure(['isSharing', 'url', 'isNgrokInstalled']);
    }

    public function test_stop_sharing(): void
    {
        $mock = $this->createMock(ValetNgrokServiceInterface::class);
        $mock->expects($this->once())->method('stopSharing');

        $this->app->instance(ValetNgrokServiceInterface::class, $mock);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/valet/share/stop')
            ->assertOk();
    }

    public function test_share_requires_site_name(): void
    {
        $mock = $this->createMock(ValetNgrokServiceInterface::class);

        $this->app->instance(ValetNgrokServiceInterface::class, $mock);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/valet/share', ['site' => ''])
            ->assertStatus(422);
    }
}
