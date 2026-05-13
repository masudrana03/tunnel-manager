<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Native;

use App\Services\Native\FileSystemHelper;
use App\Services\Native\NginxConfigManager;
use App\Services\Native\SiteIsolationService;
use App\Services\Native\SupraConfigRepository;
use App\Services\Native\SystemService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class SiteIsolationServiceTest extends TestCase
{
    private SupraConfigRepository&MockObject $config;

    private FileSystemHelper&MockObject $fs;

    private NginxConfigManager&MockObject $nginx;

    private SystemService&MockObject $system;

    private SiteIsolationService $service;

    protected function setUp(): void
    {
        $this->config = $this->createMock(SupraConfigRepository::class);
        $this->fs = $this->createMock(FileSystemHelper::class);
        $this->nginx = $this->createMock(NginxConfigManager::class);
        $this->system = $this->createMock(SystemService::class);

        $this->service = new SiteIsolationService(
            $this->config,
            $this->fs,
            $this->nginx,
            $this->system,
        );

        $this->config->method('getDomain')->willReturn('test');
    }

    public function test_isolate_sets_php_version_for_site(): void
    {
        $phpVersion = '8.2';

        $this->config->method('parseDomain')->willReturn('myapp.test');
        $this->config->method('sitesPath')->willReturn('/home/test/.config/supra/Sites');
        $this->config->method('logPath')->willReturn('/home/test/.config/supra/Log');
        $this->config->method('getPort')->willReturn(80);

        $this->system->method('unitExists')->with('php8.2-fpm')->willReturn(true);
        $this->system->method('isActive')->with('php8.2-fpm')->willReturn(true);

        $this->nginx->method('siteExists')->willReturn(true);
        $this->nginx->expects($this->once())->method('updateSiteConfig');

        // Record isolation
        $this->config->method('get')->with('isolated_sites', [])->willReturn([]);
        $this->config->expects($this->once())->method('set')->with('isolated_sites', ['myapp' => '8.2']);

        $result = $this->service->isolate('myapp.test', $phpVersion);

        $this->assertTrue($result['isolated']);
        $this->assertEquals('myapp', $result['site']);
        $this->assertEquals('8.2', $result['php_version']);
    }

    public function test_isolate_throws_if_php_fpm_not_installed(): void
    {
        $this->config->method('parseDomain')->willReturn('myapp.test');

        $this->system->method('unitExists')->with('php7.4-fpm')->willReturn(false);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('not installed');

        $this->service->isolate('myapp.test', '7.4');
    }

    public function test_unisolate_reverts_to_global_php(): void
    {
        $this->config->method('parseDomain')->willReturn('myapp.test');
        $this->config->method('getPhpVersion')->willReturn('8.3');
        $this->config->method('sitesPath')->willReturn('/home/test/.config/supra/Sites');
        $this->config->method('logPath')->willReturn('/home/test/.config/supra/Log');
        $this->config->method('getPort')->willReturn(80);

        $this->nginx->method('siteExists')->willReturn(true);
        $this->nginx->expects($this->once())->method('updateSiteConfig');

        // Remove isolation record
        $this->config->method('get')->with('isolated_sites', [])->willReturn(['myapp' => '8.2']);
        $this->config->expects($this->once())->method('set')->with('isolated_sites', []);

        $result = $this->service->unisolate('myapp.test');

        $this->assertTrue($result['unisolated']);
        $this->assertEquals('8.3', $result['reverted_to']);
    }

    public function test_get_isolated_version_returns_null_if_not_isolated(): void
    {
        $this->config->method('parseDomain')->willReturn('myapp.test');
        $this->config->method('get')->with('isolated_sites', [])->willReturn([]);

        $this->assertNull($this->service->getIsolatedVersion('myapp.test'));
    }

    public function test_get_isolated_version_returns_version(): void
    {
        $this->config->method('parseDomain')->willReturn('myapp.test');
        $this->config->method('get')->with('isolated_sites', [])->willReturn(['myapp' => '8.1']);

        $this->assertEquals('8.1', $this->service->getIsolatedVersion('myapp.test'));
    }

    public function test_is_isolated_returns_true(): void
    {
        $this->config->method('parseDomain')->willReturn('myapp.test');
        $this->config->method('get')->with('isolated_sites', [])->willReturn(['myapp' => '8.2']);

        $this->assertTrue($this->service->isIsolated('myapp.test'));
    }

    public function test_is_isolated_returns_false(): void
    {
        $this->config->method('parseDomain')->willReturn('myapp.test');
        $this->config->method('get')->with('isolated_sites', [])->willReturn([]);

        $this->assertFalse($this->service->isIsolated('myapp.test'));
    }

    public function test_get_effective_php_version_returns_isolated_if_set(): void
    {
        $this->config->method('parseDomain')->willReturn('myapp.test');
        $this->config->method('get')->with('isolated_sites', [])->willReturn(['myapp' => '8.1']);
        $this->config->method('getPhpVersion')->willReturn('8.3');

        // Should return isolated version, not global
        $this->assertEquals('8.1', $this->service->getEffectivePhpVersion('myapp.test'));
    }

    public function test_get_effective_php_version_falls_back_to_global(): void
    {
        $this->config->method('parseDomain')->willReturn('myapp.test');
        $this->config->method('get')->with('isolated_sites', [])->willReturn([]);
        $this->config->method('getPhpVersion')->willReturn('8.3');

        $this->assertEquals('8.3', $this->service->getEffectivePhpVersion('myapp.test'));
    }

    public function test_get_effective_php_version_falls_back_to_default(): void
    {
        $this->config->method('parseDomain')->willReturn('myapp.test');
        $this->config->method('get')->with('isolated_sites', [])->willReturn([]);
        $this->config->method('getPhpVersion')->willReturn(null);

        $this->assertEquals('8.3', $this->service->getEffectivePhpVersion('myapp.test'));
    }

    public function test_fpm_socket_path_format(): void
    {
        $this->assertEquals(
            '/run/php/valet82.sock',
            $this->service->fpmSocketPath('8.2')
        );

        $this->assertEquals(
            '/run/php/valet83.sock',
            $this->service->fpmSocketPath('8.3')
        );

        $this->assertEquals(
            '/run/php/valet74.sock',
            $this->service->fpmSocketPath('7.4')
        );
    }

    public function test_get_all_isolated_returns_map(): void
    {
        $map = ['site-a' => '8.1', 'site-b' => '8.2'];
        $this->config->method('get')->with('isolated_sites', [])->willReturn($map);

        $result = $this->service->getAllIsolated();

        $this->assertEquals($map, $result);
    }
}
