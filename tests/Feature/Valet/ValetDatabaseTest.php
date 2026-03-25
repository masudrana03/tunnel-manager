<?php

declare(strict_types=1);

namespace Tests\Feature\Valet;

use App\Contracts\ValetDatabaseServiceInterface;
use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ValetDatabaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        AppSetting::setValue('setup_complete', 'true');
    }

    public function test_database_index_renders(): void
    {
        $mock = $this->createMock(ValetDatabaseServiceInterface::class);
        $mock->method('isDatabaseConfigured')->willReturn(true);
        $mock->method('listDatabases')->willReturn([
            ['name' => 'myapp', 'size' => '1.2 MB', 'tables' => 12],
        ]);

        $this->app->instance(ValetDatabaseServiceInterface::class, $mock);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/valet/database')
            ->assertOk();
    }

    public function test_database_index_shows_unconfigured_state(): void
    {
        $mock = $this->createMock(ValetDatabaseServiceInterface::class);
        $mock->method('isDatabaseConfigured')->willReturn(false);

        $this->app->instance(ValetDatabaseServiceInterface::class, $mock);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/valet/database')
            ->assertOk();
    }

    public function test_create_database(): void
    {
        $mock = $this->createMock(ValetDatabaseServiceInterface::class);
        $mock->expects($this->once())->method('createDatabase')->with('testdb');

        $this->app->instance(ValetDatabaseServiceInterface::class, $mock);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/valet/database/create', ['name' => 'testdb'])
            ->assertOk()
            ->assertJsonStructure(['message']);
    }

    public function test_create_database_validates_name(): void
    {
        $mock = $this->createMock(ValetDatabaseServiceInterface::class);
        $mock->expects($this->never())->method('createDatabase');

        $this->app->instance(ValetDatabaseServiceInterface::class, $mock);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/valet/database/create', ['name' => 'invalid name!'])
            ->assertStatus(422);
    }

    public function test_drop_database(): void
    {
        $mock = $this->createMock(ValetDatabaseServiceInterface::class);
        $mock->expects($this->once())->method('dropDatabase')->with('testdb');

        $this->app->instance(ValetDatabaseServiceInterface::class, $mock);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/valet/database/drop', ['name' => 'testdb'])
            ->assertOk();
    }

    public function test_drop_database_requires_name(): void
    {
        $mock = $this->createMock(ValetDatabaseServiceInterface::class);
        $mock->expects($this->never())->method('dropDatabase');

        $this->app->instance(ValetDatabaseServiceInterface::class, $mock);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/valet/database/drop', ['name' => ''])
            ->assertStatus(422);
    }

    public function test_reset_database(): void
    {
        $mock = $this->createMock(ValetDatabaseServiceInterface::class);
        $mock->expects($this->once())->method('resetDatabase')->with('testdb');

        $this->app->instance(ValetDatabaseServiceInterface::class, $mock);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/valet/database/reset', ['name' => 'testdb'])
            ->assertOk();
    }
}
