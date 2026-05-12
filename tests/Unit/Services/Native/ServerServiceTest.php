<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Native;

use App\Services\Native\DnsMasqService;
use App\Services\Native\FileSystemHelper;
use App\Services\Native\NginxConfigManager;
use App\Services\Native\PhpFpmService;
use App\Services\Native\ServerService;
use App\Services\Native\SupraConfigRepository;
use App\Services\Native\SystemService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class ServerServiceTest extends TestCase
{
    private SupraConfigRepository&MockObject $config;

    private SystemService&MockObject $system;

    private FileSystemHelper&MockObject $fs;

    private NginxConfigManager&MockObject $nginx;

    private DnsMasqService&MockObject $dns;

    private PhpFpmService&MockObject $phpFpm;

    private ServerService $service;

    protected function setUp(): void
    {
        $this->config = $this->createMock(SupraConfigRepository::class);
        $this->system = $this->createMock(SystemService::class);
        $this->fs = $this->createMock(FileSystemHelper::class);
        $this->nginx = $this->createMock(NginxConfigManager::class);
        $this->dns = $this->createMock(DnsMasqService::class);
        $this->phpFpm = $this->createMock(PhpFpmService::class);

        $this->service = new ServerService(
            $this->config,
            $this->system,
            $this->fs,
            $this->nginx,
            $this->dns,
            $this->phpFpm,
        );

        $this->config->method('getPhpVersion')->willReturn('8.3');
    }

    public function test_start_starts_all_services(): void
    {
        $this->system->method('start')->willReturn(true);

        $result = $this->service->start();

        $this->assertTrue($result['started']);
        $this->assertArrayHasKey('nginx', $result['services']);
        $this->assertArrayHasKey('php8.3-fpm', $result['services']);
        $this->assertArrayHasKey('dnsmasq', $result['services']);
    }

    public function test_start_reports_failure_if_any_fails(): void
    {
        $this->system->method('start')->willReturnCallback(function (string $svc) {
            return $svc !== 'nginx'; // nginx fails
        });

        $result = $this->service->start();

        $this->assertFalse($result['started']);
    }

    public function test_stop_stops_all_services(): void
    {
        $this->system->method('stop')->willReturn(true);

        $result = $this->service->stop();

        $this->assertTrue($result['stopped']);
    }

    public function test_restart_restarts_all_services(): void
    {
        $this->system->method('restart')->willReturn(true);

        $result = $this->service->restart();

        $this->assertTrue($result['restarted']);
    }

    public function test_status_returns_all_service_info(): void
    {
        $this->system->method('isActive')->willReturn(true);
        $this->system->method('isEnabled')->willReturn(true);

        $status = $this->service->status();

        $this->assertTrue($status['all_running']);
        $this->assertCount(3, $status['services']);
        $this->assertTrue($status['services']['nginx']['running']);
    }

    public function test_status_reports_not_all_running_if_any_stopped(): void
    {
        $this->system->method('isActive')->willReturnCallback(function (string $svc) {
            return $svc !== 'dnsmasq';
        });
        $this->system->method('isEnabled')->willReturn(true);

        $status = $this->service->status();

        $this->assertFalse($status['all_running']);
        $this->assertFalse($status['services']['dnsmasq']['running']);
    }

    public function test_managed_services_returns_list(): void
    {
        $services = $this->service->managedServices();

        $this->assertEquals(['nginx', 'php8.3-fpm', 'dnsmasq'], $services);
    }

    public function test_get_logs_returns_log_content(): void
    {
        $this->config->method('logPath')->willReturn('/home/test/.config/supra/Log');
        $this->config->method('getPhpVersion')->willReturn('8.3');

        $this->fs->method('exists')->willReturn(true);
        $this->fs->method('get')->willReturn("line1\nline2\nline3");

        $result = $this->service->getLogs('nginx', 10);

        $this->assertEquals('nginx', $result['service']);
        $this->assertGreaterThan(0, $result['lines']);
    }

    public function test_get_logs_returns_message_if_no_logs(): void
    {
        $this->config->method('logPath')->willReturn('/home/test/.config/supra/Log');

        $this->fs->method('exists')->willReturn(false);

        $result = $this->service->getLogs('nginx');

        $this->assertEquals(0, $result['lines']);
        $this->assertStringContainsString('No logs found', $result['log']);
    }
}
