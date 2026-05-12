<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Native;

use App\Services\Native\FileSystemHelper;
use PHPUnit\Framework\TestCase;

final class FileSystemHelperTest extends TestCase
{
    private FileSystemHelper $fs;

    private string $tmpDir;

    protected function setUp(): void
    {
        $this->fs = new FileSystemHelper;
        $this->tmpDir = sys_get_temp_dir().'/fs_test_'.uniqid();
        mkdir($this->tmpDir, 0755, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tmpDir)) {
            $this->fs->removeDir($this->tmpDir);
        }
    }

    // --- exists / isDir / isFile ---

    public function test_exists_returns_true_for_existing_path(): void
    {
        $file = $this->tmpDir.'/test.txt';
        file_put_contents($file, 'hello');

        $this->assertTrue($this->fs->exists($file));
    }

    public function test_exists_returns_false_for_missing_path(): void
    {
        $this->assertFalse($this->fs->exists($this->tmpDir.'/nope.txt'));
    }

    public function test_is_dir(): void
    {
        $this->assertTrue($this->fs->isDir($this->tmpDir));
        $this->assertFalse($this->fs->isDir($this->tmpDir.'/fake'));
    }

    public function test_is_file(): void
    {
        $file = $this->tmpDir.'/file.txt';
        file_put_contents($file, 'data');

        $this->assertTrue($this->fs->isFile($file));
        $this->assertFalse($this->fs->isFile($this->tmpDir));
    }

    // --- mkdir ---

    public function test_mkdir_creates_directory(): void
    {
        $dir = $this->tmpDir.'/new/sub/dir';

        $this->fs->mkdir($dir);

        $this->assertTrue(is_dir($dir));
    }

    public function test_mkdir_idempotent(): void
    {
        $dir = $this->tmpDir.'/existing';

        $this->fs->mkdir($dir);
        $this->fs->mkdir($dir); // should not throw

        $this->assertTrue(is_dir($dir));
    }

    // --- put / get / append ---

    public function test_put_and_get(): void
    {
        $file = $this->tmpDir.'/test.txt';

        $this->fs->put($file, 'hello world');

        $this->assertTrue($this->fs->isFile($file));
        $this->assertSame('hello world', $this->fs->get($file));
    }

    public function test_put_creates_parent_dirs(): void
    {
        $file = $this->tmpDir.'/deep/nested/file.txt';

        $this->fs->put($file, 'content');

        $this->assertSame('content', $this->fs->get($file));
    }

    public function test_append(): void
    {
        $file = $this->tmpDir.'/log.txt';

        $this->fs->put($file, 'line1');
        $this->fs->append($file, "\nline2");

        $this->assertSame("line1\nline2", $this->fs->get($file));
    }

    // --- removeFile ---

    public function test_remove_file(): void
    {
        $file = $this->tmpDir.'/gone.txt';
        file_put_contents($file, 'bye');

        $this->fs->removeFile($file);

        $this->assertFalse(file_exists($file));
    }

    public function test_remove_file_nonexistent_does_not_throw(): void
    {
        $this->fs->removeFile($this->tmpDir.'/nope.txt');
        $this->assertTrue(true); // no exception
    }

    // --- copy ---

    public function test_copy_file(): void
    {
        $src = $this->tmpDir.'/src.txt';
        $dst = $this->tmpDir.'/dst.txt';

        $this->fs->put($src, 'copy me');
        $this->fs->copy($src, $dst);

        $this->assertTrue(file_exists($dst));
        $this->assertSame('copy me', $this->fs->get($dst));
    }

    // --- move ---

    public function test_move_file(): void
    {
        $src = $this->tmpDir.'/src.txt';
        $dst = $this->tmpDir.'/moved.txt';

        $this->fs->put($src, 'move me');
        $this->fs->move($src, $dst);

        $this->assertFalse(file_exists($src));
        $this->assertSame('move me', $this->fs->get($dst));
    }

    // --- symlink ---

    public function test_symlink_create_and_read(): void
    {
        $target = $this->tmpDir.'/target.txt';
        $link = $this->tmpDir.'/link.txt';

        $this->fs->put($target, 'target content');
        $this->fs->symlink($target, $link);

        $this->assertTrue($this->fs->isLink($link));
        $this->assertSame($target, $this->fs->readLink($link));
    }

    public function test_symlink_overwrites_existing(): void
    {
        $target = $this->tmpDir.'/target.txt';
        $link = $this->tmpDir.'/link.txt';

        $this->fs->put($target, 'v1');
        $this->fs->symlink($target, $link);

        // New target
        $target2 = $this->tmpDir.'/target2.txt';
        $this->fs->put($target2, 'v2');
        $this->fs->symlink($target2, $link);

        $this->assertSame($target2, $this->fs->readLink($link));
    }

    public function test_readlink_returns_null_for_non_link(): void
    {
        $this->assertNull($this->fs->readLink($this->tmpDir));
    }

    // --- listDir / listFiles ---

    public function test_list_dir(): void
    {
        mkdir($this->tmpDir.'/sub');
        file_put_contents($this->tmpDir.'/a.txt', '');
        file_put_contents($this->tmpDir.'/b.php', '');

        $items = $this->fs->listDir($this->tmpDir);

        $this->assertContains('a.txt', $items);
        $this->assertContains('b.php', $items);
        $this->assertContains('sub', $items);
    }

    public function test_list_dir_excludes_hidden(): void
    {
        file_put_contents($this->tmpDir.'/.hidden', '');
        file_put_contents($this->tmpDir.'/visible.txt', '');

        $items = $this->fs->listDir($this->tmpDir, hidden: false);

        $this->assertContains('visible.txt', $items);
        $this->assertNotContains('.hidden', $items);
    }

    public function test_list_dir_includes_hidden_when_requested(): void
    {
        file_put_contents($this->tmpDir.'/.hidden', '');

        $items = $this->fs->listDir($this->tmpDir, hidden: true);

        $this->assertContains('.hidden', $items);
    }

    public function test_list_files_with_extension(): void
    {
        file_put_contents($this->tmpDir.'/a.php', '');
        file_put_contents($this->tmpDir.'/b.php', '');
        file_put_contents($this->tmpDir.'/c.txt', '');

        $files = $this->fs->listFiles($this->tmpDir, 'php');

        $this->assertCount(2, $files);
        foreach ($files as $f) {
            $this->assertStringEndsWith('.php', $f);
        }
    }

    public function test_list_files_all(): void
    {
        file_put_contents($this->tmpDir.'/a.txt', '');
        file_put_contents($this->tmpDir.'/b.php', '');

        $files = $this->fs->listFiles($this->tmpDir);

        $this->assertCount(2, $files);
    }

    // --- removeDir ---

    public function test_remove_dir_recursive(): void
    {
        mkdir($this->tmpDir.'/sub/deep', 0755, true);
        file_put_contents($this->tmpDir.'/sub/deep/file.txt', 'data');
        file_put_contents($this->tmpDir.'/root.txt', 'data');

        $this->fs->removeDir($this->tmpDir);

        $this->assertFalse(is_dir($this->tmpDir));
    }

    public function test_remove_dir_on_nonexistent_does_not_throw(): void
    {
        $this->fs->removeDir($this->tmpDir.'/nonexistent');
        $this->assertTrue(true);
    }

    // --- copyDir ---

    public function test_copy_dir(): void
    {
        $src = $this->tmpDir.'/src';
        $dst = $this->tmpDir.'/dst';

        mkdir($src.'/sub', 0755, true);
        file_put_contents($src.'/a.txt', 'file a');
        file_put_contents($src.'/sub/b.txt', 'file b');

        $this->fs->copyDir($src, $dst);

        $this->assertTrue(file_exists($dst.'/a.txt'));
        $this->assertSame('file a', file_get_contents($dst.'/a.txt'));
        $this->assertTrue(file_exists($dst.'/sub/b.txt'));
        $this->assertSame('file b', file_get_contents($dst.'/sub/b.txt'));
    }

    // --- chmod ---

    public function test_chmod(): void
    {
        $file = $this->tmpDir.'/perm.txt';
        file_put_contents($file, 'data');

        $this->fs->chmod($file, 0777);

        $perms = fileperms($file) & 0777;
        $this->assertSame(0777, $perms);
    }

    // --- Utility ---

    public function test_home_dir_returns_string(): void
    {
        $home = $this->fs->homeDir();

        $this->assertNotEmpty($home);
        $this->assertDirectoryExists($home);
    }

    public function test_current_user_returns_string(): void
    {
        $user = $this->fs->currentUser();

        $this->assertNotEmpty($user);
    }

    public function test_touch_creates_file(): void
    {
        $file = $this->tmpDir.'/touched.txt';

        $this->fs->touch($file);

        $this->assertTrue(file_exists($file));
    }

    public function test_file_size(): void
    {
        $file = $this->tmpDir.'/size.txt';
        file_put_contents($file, '12345');

        $this->assertSame(5, $this->fs->fileSize($file));
    }

    public function test_file_size_nonexistent(): void
    {
        $this->assertSame(0, $this->fs->fileSize($this->tmpDir.'/nope.txt'));
    }

    public function test_last_modified(): void
    {
        $file = $this->tmpDir.'/time.txt';
        file_put_contents($file, 'data');

        $mtime = $this->fs->lastModified($file);

        $this->assertGreaterThan(0, $mtime);
    }

    public function test_ensure_dir(): void
    {
        $dir = $this->tmpDir.'/ensured';

        $this->fs->ensureDir($dir);

        $this->assertTrue(is_dir($dir));
    }

    public function test_ensure_dir_idempotent(): void
    {
        $dir = $this->tmpDir.'/ensured';

        $this->fs->ensureDir($dir);
        $this->fs->ensureDir($dir);

        $this->assertTrue(is_dir($dir));
    }

    public function test_ensure_file(): void
    {
        $file = $this->tmpDir.'/ensured.txt';

        $this->fs->ensureFile($file);

        $this->assertTrue(file_exists($file));
        $this->assertSame('', file_get_contents($file));
    }
}
