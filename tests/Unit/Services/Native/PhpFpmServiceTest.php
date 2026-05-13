<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Native;

use App\Services\Native\FileSystemHelper;
use App\Services\Native\PhpFpmService;
use App\Services\Native\SupraConfigRepository;
use App\Services\Native\SystemService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class PhpFpmServiceTest extends TestCase
{
    private SupraConfigRepository&MockObject $config;

    private FileSystemHelper&MockObject $fs;

    private SystemService&MockObject $system;

    private PhpFpmService $service;

    protected function setUp(): void
    {
        $this->config = $this->createMock(SupraConfigRepository::class);
        $this->fs = $this->createMock(FileSystemHelper::class);
        $this->system = $this->createMock(SystemService::class);

        $this->service = new PhpFpmService(
            $this->config,
            $this->fs,
            $this->system,
        );
    }

    public function test_socket_file_name_format(): void
    {
        $this->assertEquals('valet82.sock', $this->service->socketFileName('8.2'));
        $this->assertEquals('valet83.sock', $this->service->socketFileName('8.3'));
        $this->assertEquals('valet74.sock', $this->service->socketFileName('7.4'));
        $this->assertEquals('valet84.sock', $this->service->socketFileName('8.4'));
    }

    public function test_socket_path_format(): void
    {
        $this->assertEquals('/run/php/valet82.sock', $this->service->socketPath('8.2'));
        $this->assertEquals('/run/php/valet83.sock', $this->service->socketPath('8.3'));
    }

    public function test_service_name_format(): void
    {
        $this->assertEquals('php8.2-fpm', $this->service->serviceName('8.2'));
        $this->assertEquals('php8.3-fpm', $this->service->serviceName('8.3'));
        $this->assertEquals('php7.4-fpm', $this->service->serviceName('7.4'));
    }

    public function test_pool_config_path(): void
    {
        $this->assertEquals(
            '/etc/php/8.2/fpm/pool.d/supra-pool.conf',
            $this->service->poolConfigPath('8.2')
        );
    }

    public function test_restart_delegates_to_system(): void
    {
        $this->system->expects($this->once())
            ->method('restart')
            ->with('php8.3-fpm')
            ->willReturn(true);

        $this->assertTrue($this->service->restart('8.3'));
    }

    public function test_stop_delegates_to_system(): void
    {
        $this->system->expects($this->once())
            ->method('stop')
            ->with('php8.2-fpm')
            ->willReturn(true);

        $this->assertTrue($this->service->stop('8.2'));
    }

    public function test_is_running_checks_active(): void
    {
        $this->system->expects($this->once())
            ->method('isActive')
            ->with('php8.3-fpm')
            ->willReturn(true);

        $this->assertTrue($this->service->isRunning('8.3'));
    }

    public function test_install_throws_if_fpm_not_installed(): void
    {
        $this->system->method('unitExists')->with('php7.4-fpm')->willReturn(false);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('not installed');

        $this->service->install('7.4');
    }

    public function test_switch_version_throws_if_not_installed(): void
    {
        $this->config->method('getPhpVersion')->willReturn('8.2');
        $this->system->method('unitExists')->willReturnMap([
            ['php8.4-fpm', false],
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('not installed');

        $this->service->switchVersion('8.4');
    }

    public function test_switch_version_requires_sudo_for_pool_config(): void
    {
        $this->config->method('getPhpVersion')->willReturn('8.2');
        $this->system->method('unitExists')->willReturn(true);
        $this->system->method('isActive')->willReturn(true);

        // writePoolConfig uses sudo exec — will fail in test env
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Failed to write FPM pool config');

        $this->service->switchVersion('8.3');
    }

    public function test_remove_pool_config_returns_false_if_no_file(): void
    {
        // /etc/php/7.4/fpm/pool.d/supra-pool.conf doesn't exist
        $result = $this->service->removePoolConfig('7.4');

        $this->assertFalse($result);
    }
}
