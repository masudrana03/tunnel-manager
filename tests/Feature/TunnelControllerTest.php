<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\CloudflaredServiceInterface;
use App\Enums\TunnelStatus;
use App\Models\AppSetting;
use App\Models\Project;
use App\Models\TunnelSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

final class TunnelControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        AppSetting::setValue('setup_complete', 'true');
    }

    public function test_start_tunnel_creates_session(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $this->mock(CloudflaredServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true)->zeroOrMoreTimes();
            $mock->shouldReceive('start')->once()->andReturn(12345);
        });

        $this->app->bind(\App\Actions\BuildTrayMenuAction::class, fn () => new class
        {
            public function execute(): void {}
        });

        $response = $this->actingAs($user)
            ->postJson(route('tunnels.start', $project));

        $response->assertOk();
        $response->assertJson(['status' => 'running', 'pid' => 12345]);
        $this->assertDatabaseHas('tunnel_sessions', [
            'project_id' => $project->id,
            'pid' => 12345,
            'status' => TunnelStatus::Running->value,
        ]);
    }

    public function test_start_returns_409_when_already_running(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        TunnelSession::factory()->create([
            'project_id' => $project->id,
            'pid' => 999,
            'status' => TunnelStatus::Running->value,
            'started_at' => Carbon::now(),
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('tunnels.start', $project));

        $response->assertStatus(409);
        $response->assertJson(['status' => 'already_running']);
    }

    public function test_stop_tunnel_updates_session_status(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();
        $session = TunnelSession::factory()->create([
            'project_id' => $project->id,
            'pid' => 999,
            'status' => TunnelStatus::Running->value,
            'started_at' => Carbon::now(),
        ]);

        $this->mock(CloudflaredServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true)->zeroOrMoreTimes();
            $mock->shouldReceive('stop')->once()->with(999);
            $mock->shouldReceive('getLogs')->once()->andReturn('');
        });

        $this->app->bind(\App\Actions\BuildTrayMenuAction::class, fn () => new class
        {
            public function execute(): void {}
        });

        $response = $this->actingAs($user)
            ->postJson(route('tunnels.stop', $project));

        $response->assertOk();
        $response->assertJson(['status' => 'stopped']);
        $this->assertDatabaseHas('tunnel_sessions', [
            'id' => $session->id,
            'status' => TunnelStatus::Stopped->value,
        ]);
    }

    public function test_stop_returns_409_when_not_running(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();

        $response = $this->actingAs($user)
            ->postJson(route('tunnels.stop', $project));

        $response->assertStatus(409);
        $response->assertJson(['status' => 'not_running']);
    }

    public function test_status_returns_correct_json(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();
        TunnelSession::factory()->create([
            'project_id' => $project->id,
            'pid' => 5555,
            'status' => TunnelStatus::Running->value,
            'started_at' => Carbon::now(),
        ]);

        $this->mock(CloudflaredServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true)->zeroOrMoreTimes();
            $mock->shouldReceive('isRunning')->once()->with(5555)->andReturn(true);
        });

        $response = $this->actingAs($user)
            ->getJson(route('tunnels.status', $project));

        $response->assertOk();
        $response->assertJson(['status' => 'running', 'pid' => 5555]);
    }

    public function test_status_marks_dead_process_as_error(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create();
        $session = TunnelSession::factory()->create([
            'project_id' => $project->id,
            'pid' => 7777,
            'status' => TunnelStatus::Running->value,
            'started_at' => Carbon::now(),
        ]);

        $this->mock(CloudflaredServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isInstalled')->andReturn(true)->zeroOrMoreTimes();
            $mock->shouldReceive('isRunning')->once()->with(7777)->andReturn(false);
        });

        $response = $this->actingAs($user)
            ->getJson(route('tunnels.status', $project));

        $response->assertOk();
        $response->assertJson(['status' => 'error']);
        $this->assertDatabaseHas('tunnel_sessions', [
            'id' => $session->id,
            'status' => TunnelStatus::Error->value,
        ]);
    }
}
