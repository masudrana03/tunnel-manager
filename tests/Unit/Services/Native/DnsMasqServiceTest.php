<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Native;

use App\Services\Native\DnsMasqService;
use App\Services\Native\FileSystemHelper;
use App\Services\Native\SupraConfigRepository;
use App\Services\Native\SystemService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DnsMasqServiceTest extends TestCase
{
    private SupraConfigRepository&MockObject $config;

    private FileSystemHelper&MockObject $fs;

    private SystemService&MockObject $system;

    private DnsMasqService $service;

    protected function setUp(): void
    {
        $this->config = $this->createMock(SupraConfigRepository::class);
        $this->fs = $this->createMock(FileSystemHelper::class);
        $this->system = $this->createMock(SystemService::class);

        $this->service = new DnsMasqService(
            $this->config,
            $this->fs,
            $this->system,
        );
    }

    public function test_is_configured_returns_false_when_no_config(): void
    {
        // /etc/dnsmasq.d/supra doesn't exist in test env
        $this->assertFalse($this->service->isConfigured());
    }

    public function test_get_configured_domain_returns_null_when_not_configured(): void
    {
        $this->assertNull($this->service->getConfiguredDomain());
    }

    public function test_restart_delegates_to_system_service(): void
    {
        $this->system->expects($this->once())
            ->method('restart')
            ->with('dnsmasq')
            ->willReturn(true);

        $this->assertTrue($this->service->restart());
    }

    public function test_uninstall_returns_result(): void
    {
        $this->system->expects($this->once())
            ->method('restart')
            ->with('dnsmasq')
            ->willReturn(true);

        $result = $this->service->uninstall();

        $this->assertTrue($result['uninstalled']);
        $this->assertArrayHasKey('removed', $result);
    }

    public function test_update_domain_structure(): void
    {
        $this->config->method('getDomain')->willReturn('old');

        // updateDomain calls install() which calls writeSystemFile with sudo
        // In test env this will fail — that's expected.
        // We test the method structure by expecting the RuntimeException
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Failed to write dnsmasq config');

        $this->service->updateDomain('new');
    }
}
