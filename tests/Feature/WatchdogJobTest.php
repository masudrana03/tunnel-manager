<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\BuildTrayMenuAction;
use App\Actions\SendCrashNotification;
use App\Contracts\CloudflaredServiceInterface;
use App\Enums\TunnelStatus;
use App\Jobs\WatchdogJob;
use App\Models\Project;
use App\Models\TunnelSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

final class WatchdogJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_marks_dead_sessions_as_error(): void
    {
        $project = Project::factory()->create();
        $session = TunnelSession::factory()->create([
            'project_id' => $project->id,
            'pid' => 1234,
            'status' => TunnelStatus::Running->value,
            'started_at' => Carbon::now(),
        ]);

        $cloudflared = $this->mock(CloudflaredServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isRunning')->once()->with(1234)->andReturn(false);
        });

        $this->app->bind(BuildTrayMenuAction::class, fn () => new class
        {
            public function execute(): void {}
        });

        $this->app->bind(SendCrashNotification::class, fn () => new class
        {
            public function execute(Project $project): void {}
        });

        (new WatchdogJob())->handle($cloudflared);

        $this->assertDatabaseHas('tunnel_sessions', [
            'id' => $session->id,
            'status' => TunnelStatus::Error->value,
        ]);

        $fresh = $session->fresh();
        $this->assertNotNull($fresh);
        $this->assertNotNull($fresh->stopped_at);
    }

    public function test_leaves_alive_sessions_running(): void
    {
        $project = Project::factory()->create();
        $session = TunnelSession::factory()->create([
            'project_id' => $project->id,
            'pid' => 5678,
            'status' => TunnelStatus::Running->value,
            'started_at' => Carbon::now(),
        ]);

        $cloudflared = $this->mock(CloudflaredServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isRunning')->once()->with(5678)->andReturn(true);
        });

        (new WatchdogJob())->handle($cloudflared);

        $this->assertDatabaseHas('tunnel_sessions', [
            'id' => $session->id,
            'status' => TunnelStatus::Running->value,
        ]);
    }

    public function test_updates_stopped_at_timestamp(): void
    {
        $project = Project::factory()->create();
        $session = TunnelSession::factory()->create([
            'project_id' => $project->id,
            'pid' => 9999,
            'status' => TunnelStatus::Running->value,
            'started_at' => Carbon::now(),
            'stopped_at' => null,
        ]);

        $cloudflared = $this->mock(CloudflaredServiceInterface::class, function ($mock): void {
            $mock->shouldReceive('isRunning')->once()->with(9999)->andReturn(false);
        });

        $this->app->bind(BuildTrayMenuAction::class, fn () => new class
        {
            public function execute(): void {}
        });

        $this->app->bind(SendCrashNotification::class, fn () => new class
        {
            public function execute(Project $project): void {}
        });

        (new WatchdogJob())->handle($cloudflared);

        $fresh = $session->fresh();
        $this->assertNotNull($fresh);
        $this->assertNotNull($fresh->stopped_at);
    }
}
