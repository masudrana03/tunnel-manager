<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\FileService;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class FileServiceTest extends TestCase
{
    private FileService $fileService;

    private string $testDir;

    private string $testPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fileService = $this->app->make(FileService::class);
        $this->testPath = sys_get_temp_dir().'/tunnel_manager_test';
        $this->testDir = $this->testPath.'/test';

        // Clean up any existing test directory
        if (is_dir($this->testPath)) {
            File::deleteDirectory($this->testPath);
        }

        // Create test directory
        mkdir($this->testPath, 0755, true);
        mkdir($this->testDir, 0755, true);
    }

    protected function tearDown(): void
    {
        // Clean up test directory
        if (is_dir($this->testPath)) {
            File::deleteDirectory($this->testPath);
        }

        parent::tearDown();
    }

    #[Test]
    public function it_can_list_directory_contents(): void
    {
        // Create test files
        file_put_contents($this->testDir.'/test.txt', 'content');
        file_put_contents($this->testDir.'/image.jpg', 'content');
        mkdir($this->testDir.'/subfolder');

        $items = $this->fileService->listDirectory($this->testDir);

        $this->assertCount(3, $items);
        $this->assertContains('subfolder', array_column($items, 'name'));
        $this->assertContains('test.txt', array_column($items, 'name'));
        $this->assertContains('image.jpg', array_column($items, 'name'));
    }

    #[Test]
    public function it_can_get_file_type(): void
    {
        $this->assertEquals('image', $this->fileService->getFileType('photo.jpg'));
        $this->assertEquals('video', $this->fileService->getFileType('movie.mp4'));
        $this->assertEquals('audio', $this->fileService->getFileType('sound.mp3'));
        $this->assertEquals('code', $this->fileService->getFileType('script.php'));
        $this->assertEquals('text', $this->fileService->getFileType('doc.md'));
        $this->assertEquals('other', $this->fileService->getFileType('unknown.xyz'));
    }

    #[Test]
    public function it_can_organize_by_type_in_dry_run_mode(): void
    {
        // Create test files
        file_put_contents($this->testDir.'/photo.jpg', 'content');
        file_put_contents($this->testDir.'/movie.mp4', 'content');
        file_put_contents($this->testDir.'/doc.txt', 'content');

        $groups = $this->fileService->organizeByType($this->testDir, dryRun: true);

        $this->assertArrayHasKey('image', $groups);
        $this->assertArrayHasKey('video', $groups);
        $this->assertArrayHasKey('text', $groups);
        $this->assertContains('photo.jpg', $groups['image']);
        $this->assertContains('movie.mp4', $groups['video']);
        $this->assertContains('doc.txt', $groups['text']);

        // Files should not be moved in dry run mode
        $this->assertFileExists($this->testDir.'/photo.jpg');
    }

    #[Test]
    public function it_can_organize_by_type_for_real(): void
    {
        // Create test files
        file_put_contents($this->testDir.'/photo.jpg', 'content');
        file_put_contents($this->testDir.'/movie.mp4', 'content');

        $this->fileService->organizeByType($this->testDir, dryRun: false);

        // Files should be moved to type folders
        $this->assertFileExists($this->testDir.'/image/photo.jpg');
        $this->assertFileExists($this->testDir.'/video/movie.mp4');
        $this->assertFileDoesNotExist($this->testDir.'/photo.jpg');
    }

    #[Test]
    public function it_can_organize_by_name(): void
    {
        // Create test files
        file_put_contents($this->testDir.'/apple.txt', 'content');
        file_put_contents($this->testDir.'/banana.txt', 'content');
        file_put_contents($this->testDir.'/1file.txt', 'content');

        $groups = $this->fileService->organizeByName($this->testDir, dryRun: true);

        $this->assertArrayHasKey('A', $groups);
        $this->assertArrayHasKey('B', $groups);
        $this->assertArrayHasKey('0-9', $groups);
    }

    #[Test]
    public function it_can_organize_by_date(): void
    {
        // Create test files
        file_put_contents($this->testDir.'/file1.txt', 'content');
        file_put_contents($this->testDir.'/file2.txt', 'content');

        $groups = $this->fileService->organizeByDate($this->testDir, dryRun: true);

        // Should have current year/month folder
        $currentYearMonth = date('Y/m');
        $this->assertArrayHasKey($currentYearMonth, $groups);
    }

    #[Test]
    public function it_can_get_file_stats(): void
    {
        // Create test files
        file_put_contents($this->testDir.'/file1.txt', 'content1');
        file_put_contents($this->testDir.'/file2.jpg', 'content2');

        $stats = $this->fileService->getFileStats($this->testDir);

        $this->assertEquals(2, $stats['total_files']);
        $this->assertGreaterThan(0, $stats['total_size']);
        $this->assertArrayHasKey('file_types', $stats);
        $this->assertArrayHasKey('text', $stats['file_types']);
        $this->assertArrayHasKey('image', $stats['file_types']);
    }

    #[Test]
    public function it_can_create_directory(): void
    {
        $this->fileService->createDirectory($this->testDir, 'new_folder');

        $this->assertDirectoryExists($this->testDir.'/new_folder');
    }

    #[Test]
    public function it_can_move_item(): void
    {
        file_put_contents($this->testDir.'/file.txt', 'content');
        mkdir($this->testDir.'/dest');

        $this->fileService->moveItem(
            $this->testDir.'/file.txt',
            $this->testDir.'/dest/file.txt',
        );

        $this->assertFileDoesNotExist($this->testDir.'/file.txt');
        $this->assertFileExists($this->testDir.'/dest/file.txt');
    }

    #[Test]
    public function it_can_copy_item(): void
    {
        file_put_contents($this->testDir.'/file.txt', 'content');
        mkdir($this->testDir.'/dest');

        $this->fileService->copyItem(
            $this->testDir.'/file.txt',
            $this->testDir.'/dest/file.txt',
        );

        $this->assertFileExists($this->testDir.'/file.txt');
        $this->assertFileExists($this->testDir.'/dest/file.txt');
    }

    #[Test]
    public function it_can_delete_item(): void
    {
        file_put_contents($this->testDir.'/file.txt', 'content');

        $this->fileService->deleteItem($this->testDir.'/file.txt');

        $this->assertFileDoesNotExist($this->testDir.'/file.txt');
    }

    #[Test]
    public function it_can_delete_directory(): void
    {
        mkdir($this->testDir.'/folder');
        file_put_contents($this->testDir.'/folder/file.txt', 'content');

        $this->fileService->deleteItem($this->testDir.'/folder');

        $this->assertDirectoryDoesNotExist($this->testDir.'/folder');
    }
}
