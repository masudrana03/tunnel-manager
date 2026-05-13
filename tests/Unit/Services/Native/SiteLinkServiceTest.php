<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Native;

use App\Services\Native\FileSystemHelper;
use App\Services\Native\NginxConfigManager;
use App\Services\Native\SiteLinkService;
use App\Services\Native\SupraConfigRepository;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class SiteLinkServiceTest extends TestCase
{
    private SupraConfigRepository&MockObject $config;

    private FileSystemHelper&MockObject $fs;

    private NginxConfigManager&MockObject $nginx;

    private SiteLinkService $service;

    private string $sitesPath = '/home/test/.config/supra/Sites';

    protected function setUp(): void
    {
        $this->config = $this->createMock(SupraConfigRepository::class);
        $this->fs = $this->createMock(FileSystemHelper::class);
        $this->nginx = $this->createMock(NginxConfigManager::class);

        $this->service = new SiteLinkService(
            $this->config,
            $this->fs,
            $this->nginx,
        );

        $this->config->method('sitesPath')->willReturn($this->sitesPath);
    }

    public function test_link_creates_symlink_and_nginx_config(): void
    {
        $path = '/home/test/projects/myapp';
        $name = 'myapp';

        $this->fs->method('isDir')->with($path)->willReturn(true);
        $this->fs->method('realPath')->with($path)->willReturn($path);
        $this->fs->method('isLink')->willReturnMap([
            [$this->sitesPath.'/'.$name, false],
        ]);
        $this->fs->method('exists')->willReturnMap([
            [$this->sitesPath.'/'.$name, false],
        ]);
        $this->fs->expects($this->once())
            ->method('symlink')
            ->with($path, $this->sitesPath.'/'.$name);

        $this->nginx->method('siteExists')->with($name)->willReturn(false);
        $this->nginx->expects($this->once())
            ->method('createSite')
            ->with($name, $this->callback(fn (array $opts) => $opts['root'] === $path.'/public'));

        $result = $this->service->link($path, $name);

        $this->assertEquals($this->sitesPath.'/'.$name, $result);
    }

    public function test_link_is_idempotent_when_already_linked_to_same_target(): void
    {
        $path = '/home/test/projects/myapp';
        $name = 'myapp';
        $linkPath = $this->sitesPath.'/'.$name;

        $this->fs->method('isDir')->with($path)->willReturn(true);
        $this->fs->method('realPath')->with($path)->willReturn($path);
        $this->fs->method('isLink')->with($linkPath)->willReturn(true);
        $this->fs->method('readLink')->with($linkPath)->willReturn($path);

        // Should NOT create symlink or nginx config
        $this->fs->expects($this->never())->method('symlink');
        $this->nginx->expects($this->never())->method('createSite');

        $result = $this->service->link($path, $name);

        $this->assertEquals($linkPath, $result);
    }

    public function test_link_throws_if_name_already_taken(): void
    {
        $path = '/home/test/projects/newapp';
        $name = 'myapp';
        $linkPath = $this->sitesPath.'/'.$name;

        $this->fs->method('isDir')->with($path)->willReturn(true);
        $this->fs->method('realPath')->with($path)->willReturn($path);
        $this->fs->method('isLink')->with($linkPath)->willReturn(true);
        $this->fs->method('readLink')->with($linkPath)->willReturn('/home/test/projects/oldapp');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('already linked');

        $this->service->link($path, $name);
    }

    public function test_unlink_removes_symlink_and_nginx_config(): void
    {
        $name = 'myapp';
        $linkPath = $this->sitesPath.'/'.$name;

        $this->fs->method('isLink')->with($linkPath)->willReturn(true);
        $this->fs->expects($this->once())->method('removeFile')->with($linkPath);
        $this->nginx->expects($this->once())->method('removeSite')->with($name);

        $result = $this->service->unlink($name);

        $this->assertTrue($result);
    }

    public function test_unlink_returns_false_if_not_linked(): void
    {
        $name = 'nonexistent';
        $linkPath = $this->sitesPath.'/'.$name;

        $this->fs->method('isLink')->with($linkPath)->willReturn(false);

        $result = $this->service->unlink($name);

        $this->assertFalse($result);
    }

    public function test_links_returns_all_linked_sites(): void
    {
        $this->config->method('getDomain')->willReturn('test');
        $this->config->method('getPort')->willReturn(80);

        $this->fs->method('isDir')->with($this->sitesPath)->willReturn(true);
        $this->fs->method('listDir')->with($this->sitesPath, $this->anything())->willReturn([
            'site-a',
            'site-b',
            'not-a-link-file',
        ]);

        $this->fs->method('isLink')->willReturnMap([
            [$this->sitesPath.'/site-a', true],
            [$this->sitesPath.'/site-b', true],
            [$this->sitesPath.'/not-a-link-file', false],
        ]);

        $this->fs->method('readLink')->willReturnMap([
            [$this->sitesPath.'/site-a', '/home/test/projects/site-a'],
            [$this->sitesPath.'/site-b', '/home/test/projects/site-b'],
        ]);

        $this->nginx->method('certificateExists')->willReturn(false);

        $links = $this->service->links();

        $this->assertCount(2, $links);
        $this->assertEquals('site-a', $links[0]['name']);
        $this->assertEquals('site-b', $links[1]['name']);
        $this->assertEquals('http://site-a.test', $links[0]['url']);
    }

    public function test_is_linked_returns_true_for_linked_site(): void
    {
        $this->fs->method('isLink')->with($this->sitesPath.'/myapp')->willReturn(true);

        $this->assertTrue($this->service->isLinked('myapp'));
    }

    public function test_get_link_target_returns_path(): void
    {
        $linkPath = $this->sitesPath.'/myapp';
        $target = '/home/test/projects/myapp';

        $this->fs->method('isLink')->with($linkPath)->willReturn(true);
        $this->fs->method('readLink')->with($linkPath)->willReturn($target);

        $this->assertEquals($target, $this->service->getLinkTarget('myapp'));
    }
}
