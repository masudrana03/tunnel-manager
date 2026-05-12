<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Native;

use App\Services\Native\SystemService;
use PHPUnit\Framework\TestCase;

final class SystemServiceTest extends TestCase
{
    private SystemService $service;

    protected function setUp(): void
    {
        $this->service = new SystemService;
    }

    // --- isAvailable ---

    public function test_is_available_on_linux(): void
    {
        $this->assertTrue($this->service->isAvailable());
    }

    // --- isActive ---

    public function test_is_active_returns_bool(): void
    {
        $result = $this->service->isActive('nginx');

        $this->assertIsBool($result);
    }

    public function test_is_active_fake_service_returns_false(): void
    {
        $this->assertFalse($this->service->isActive('nonexistent-service-xyz'));
    }

    // --- isEnabled ---

    public function test_is_enabled_returns_bool(): void
    {
        $result = $this->service->isEnabled('nginx');

        $this->assertIsBool($result);
    }

    public function test_is_enabled_fake_service_returns_false(): void
    {
        $this->assertFalse($this->service->isEnabled('nonexistent-service-xyz'));
    }

    // --- status ---

    public function test_status_returns_expected_keys(): void
    {
        $status = $this->service->status('nginx');

        $this->assertArrayHasKey('active', $status);
        $this->assertArrayHasKey('enabled', $status);
        $this->assertArrayHasKey('status_text', $status);
        $this->assertIsBool($status['active']);
        $this->assertIsBool($status['enabled']);
        $this->assertIsString($status['status_text']);
    }

    public function test_status_fake_service(): void
    {
        $status = $this->service->status('nonexistent-service-xyz');

        $this->assertFalse($status['active']);
    }

    // --- getPid ---

    public function test_get_pid_returns_nullable_int(): void
    {
        $pid = $this->service->getPid('nginx');

        if ($pid !== null) {
            $this->assertIsInt($pid);
            $this->assertGreaterThan(0, $pid);
        } else {
            $this->assertNull($pid);
        }
    }

    public function test_get_pid_fake_service_returns_null(): void
    {
        $this->assertNull($this->service->getPid('nonexistent-service-xyz'));
    }

    // --- listRunning ---

    public function test_list_running_returns_array(): void
    {
        $services = $this->service->listRunning();

        $this->assertIsArray($services);
    }

    // --- start/stop/restart (safe service test) ---

    public function test_start_fake_service_returns_false(): void
    {
        $result = $this->service->start('nonexistent-service-xyz');

        $this->assertFalse($result);
    }

    public function test_stop_fake_service_returns_false(): void
    {
        $result = $this->service->stop('nonexistent-service-xyz');

        $this->assertFalse($result);
    }

    public function test_restart_fake_service_returns_false(): void
    {
        $result = $this->service->restart('nonexistent-service-xyz');

        $this->assertFalse($result);
    }

    public function test_reload_fake_service_returns_false(): void
    {
        $result = $this->service->reload('nonexistent-service-xyz');

        $this->assertFalse($result);
    }

    public function test_enable_fake_service_returns_false(): void
    {
        $result = $this->service->enable('nonexistent-service-xyz');

        $this->assertFalse($result);
    }

    public function test_disable_fake_service_returns_false(): void
    {
        $result = $this->service->disable('nonexistent-service-xyz');

        $this->assertFalse($result);
    }

    // --- getMemoryUsage ---

    public function test_get_memory_usage_returns_nullable_int(): void
    {
        $mem = $this->service->getMemoryUsage('nginx');

        if ($mem !== null) {
            $this->assertIsInt($mem);
            $this->assertGreaterThanOrEqual(0, $mem);
        } else {
            $this->assertNull($mem);
        }
    }

    // --- getExecutable ---

    public function test_get_executable_returns_nullable_string(): void
    {
        $exec = $this->service->getExecutable('nginx');

        // Could be null (service not loaded) or a path
        if ($exec !== null) {
            $this->assertNotEmpty($exec);
        } else {
            $this->assertNull($exec);
        }
    }
}
