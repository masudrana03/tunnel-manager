<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\CloudflaredService;
use Tests\TestCase;

final class CloudflaredServiceTest extends TestCase
{
    public function test_is_installed_checks_system_for_cloudflared(): void
    {
        $service = new CloudflaredService();

        // Result depends on the environment; we just ensure it doesn't throw.
        $service->isInstalled();

        $this->expectNotToPerformAssertions();
    }

    public function test_is_running_returns_false_for_nonexistent_pid(): void
    {
        $service = new CloudflaredService();

        // PID 999999999 is extremely unlikely to exist
        $result = $service->isRunning(999999999);

        $this->assertFalse($result);
    }

    public function test_get_logs_returns_empty_string_when_no_log_file(): void
    {
        $service = new CloudflaredService();

        $result = $service->getLogs(0);

        $this->assertSame('', $result);
    }
}
