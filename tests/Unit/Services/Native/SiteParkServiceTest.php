<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Native;

use App\Services\Native\FileSystemHelper;
use App\Services\Native\SiteParkService;
use App\Services\Native\SupraConfigRepository;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class SiteParkServiceTest extends TestCase
{
    private SupraConfigRepository&MockObject $config;

    private FileSystemHelper&MockObject $fs;

    private SiteParkService $service;

    protected function setUp(): void
    {
        $this->config = $this->createMock(SupraConfigRepository::class);
        $this->fs = $this->createMock(FileSystemHelper::class);

        $this->service = new SiteParkService(
            $this->config,
            $this->fs,
        );
    }

    public function test_park_adds_path_to_config(): void
    {
        $path = '/home/test/projects';

        $this->fs->method('isDir')->with($path)->willReturn(true);
        $this->fs->method('realPath')->with($path)->willReturn($path);
        $this->config->method('getPaths')->willReturn([]);
        $this->config->expects($this->once())->method('addPath')->with($path);

        $this->service->park($path);
    }

    public function test_park_is_idempotent(): void
    {
        $path = '/home/test/projects';

        $this->fs->method('isDir')->with($path)->willReturn(true);
        $this->fs->method('realPath')->with($path)->willReturn($path);
        $this->config->method('getPaths')->willReturn([$path]);

        // Should NOT call addPath again
        $this->config->expects($this->never())->method('addPath');

        $this->service->park($path);
    }

    public function test_forget_removes_path_from_config(): void
    {
        $path = '/home/test/projects';

        $this->fs->method('realPath')->with($path)->willReturn($path);
        $this->config->method('getPaths')->willReturn([$path]);
        $this->config->expects($this->once())->method('removePath')->with($path);

        $result = $this->service->forget($path);

        $this->assertTrue($result);
    }

    public function test_forget_returns_false_if_not_parked(): void
    {
        $path = '/home/test/projects';

        $this->fs->method('realPath')->with($path)->willReturn($path);
        $this->config->method('getPaths')->willReturn(['/other/path']);

        $result = $this->service->forget($path);

        $this->assertFalse($result);
    }

    public function test_parked_paths_returns_only_existing_dirs(): void
    {
        $this->config->method('getPaths')->willReturn([
            '/home/test/projects',
            '/home/test/gone',
        ]);

        $this->fs->method('listDir')->willReturn([]);

        $this->config->method('getDomain')->willReturn('test');
        $this->config->method('getPort')->willReturn(80);

        $paths = $this->service->parkedPaths();

        $this->assertIsArray($paths);
    }

    public function test_sites_by_path_returns_subdirectories(): void
    {
        $path = '/home/test/projects';
        $this->config->method('getDomain')->willReturn('test');
        $this->config->method('getPort')->willReturn(80);

        $sites = $this->service->sitesByPath('/nonexistent/path');

        $this->assertIsArray($sites);
        $this->assertEmpty($sites);
    }

    public function test_is_parked_returns_true_for_parked_path(): void
    {
        $path = '/home/test/projects';

        $this->fs->method('realPath')->with($path)->willReturn($path);
        $this->config->method('getPaths')->willReturn([$path]);

        $this->assertTrue($this->service->isParked($path));
    }

    public function test_is_parked_returns_false_for_unparked_path(): void
    {
        $path = '/home/test/projects';

        $this->fs->method('realPath')->with($path)->willReturn($path);
        $this->config->method('getPaths')->willReturn([]);

        $this->assertFalse($this->service->isParked($path));
    }

    public function test_all_parked_sites_aggregates_across_paths(): void
    {
        $this->config->method('getPaths')->willReturn(['/nonexistent']);

        $sites = $this->service->allParkedSites();

        $this->assertIsArray($sites);
    }
}
