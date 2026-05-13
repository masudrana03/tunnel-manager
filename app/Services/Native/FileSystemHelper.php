<?php

declare(strict_types=1);

namespace App\Services\Native;

use RuntimeException;

class FileSystemHelper
{
    /**
     * Check if a path exists (file or directory).
     */
    public function exists(string $path): bool
    {
        return file_exists($path);
    }

    /**
     * Check if path is a directory.
     */
    public function isDir(string $path): bool
    {
        return is_dir($path);
    }

    /**
     * Check if path is a file.
     */
    public function isFile(string $path): bool
    {
        return is_file($path);
    }

    /**
     * Check if path is a symlink.
     */
    public function isLink(string $path): bool
    {
        return is_link($path);
    }

    /**
     * Check if path is readable.
     */
    public function isReadable(string $path): bool
    {
        return is_readable($path);
    }

    /**
     * Check if path is writable.
     */
    public function isWritable(string $path): bool
    {
        return is_writable($path);
    }

    // --- Directory Operations ---

    /**
     * Create a directory (with parents).
     */
    public function mkdir(string $path, int $mode = 0755): self
    {
        if (! is_dir($path) && ! mkdir($path, $mode, true) && ! is_dir($path)) {
            throw new RuntimeException("Failed to create directory: {$path}");
        }

        return $this;
    }

    /**
     * Remove a directory recursively.
     */
    public function removeDir(string $path): self
    {
        if (! is_dir($path)) {
            return $this;
        }

        $items = scandir($path);
        if ($items === false) {
            throw new RuntimeException("Failed to scan directory: {$path}");
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $fullPath = $path.'/'.$item;

            if (is_dir($fullPath)) {
                $this->removeDir($fullPath);
            } else {
                $this->removeFile($fullPath);
            }
        }

        if (! rmdir($path)) {
            throw new RuntimeException("Failed to remove directory: {$path}");
        }

        return $this;
    }

    /**
     * List directory contents (names only).
     *
     * @return array<int, string>
     */
    public function listDir(string $path, bool $hidden = false): array
    {
        if (! is_dir($path)) {
            return [];
        }

        $items = scandir($path);
        if ($items === false) {
            return [];
        }

        return array_values(array_filter($items, static function (string $item) use ($hidden): bool {
            if ($item === '.' || $item === '..') {
                return false;
            }

            if (! $hidden && str_starts_with($item, '.')) {
                return false;
            }

            return true;
        }));
    }

    /**
     * List files in a directory (full paths).
     *
     * @return array<int, string>
     */
    public function listFiles(string $path, ?string $extension = null, bool $hidden = false): array
    {
        $items = $this->listDir($path, $hidden);

        return array_values(array_filter(array_map(static function (string $item) use ($path): string {
            return $path.'/'.$item;
        }, $items), static function (string $fullPath) use ($extension): bool {
            if (! is_file($fullPath)) {
                return false;
            }

            if ($extension !== null && ! str_ends_with($fullPath, '.'.$extension)) {
                return false;
            }

            return true;
        }));
    }

    /**
     * Copy a directory recursively.
     */
    public function copyDir(string $source, string $destination): self
    {
        if (! is_dir($source)) {
            throw new RuntimeException("Source directory does not exist: {$source}");
        }

        $this->mkdir($destination);

        $items = scandir($source);
        if ($items === false) {
            throw new RuntimeException("Failed to scan directory: {$source}");
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $src = $source.'/'.$item;
            $dst = $destination.'/'.$item;

            if (is_dir($src)) {
                $this->copyDir($src, $dst);
            } else {
                if (! copy($src, $dst)) {
                    throw new RuntimeException("Failed to copy: {$src} -> {$dst}");
                }
            }
        }

        return $this;
    }

    // --- File Operations ---

    /**
     * Read file contents.
     */
    public function get(string $path): string
    {
        if (! is_file($path)) {
            throw new RuntimeException("File does not exist: {$path}");
        }

        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException("Failed to read file: {$path}");
        }

        return $content;
    }

    /**
     * Write contents to a file (overwrite).
     */
    public function put(string $path, string $content): self
    {
        $dir = dirname($path);
        if (! is_dir($dir)) {
            $this->mkdir($dir);
        }

        $written = file_put_contents($path, $content);
        if ($written === false) {
            throw new RuntimeException("Failed to write file: {$path}");
        }

        return $this;
    }

    /**
     * Append contents to a file.
     */
    public function append(string $path, string $content): self
    {
        $dir = dirname($path);
        if (! is_dir($dir)) {
            $this->mkdir($dir);
        }

        $written = file_put_contents($path, $content, FILE_APPEND);
        if ($written === false) {
            throw new RuntimeException("Failed to append to file: {$path}");
        }

        return $this;
    }

    /**
     * Remove a file.
     */
    public function removeFile(string $path): self
    {
        if (is_file($path) || is_link($path)) {
            if (! unlink($path)) {
                throw new RuntimeException("Failed to remove file: {$path}");
            }
        }

        return $this;
    }

    /**
     * Copy a file.
     */
    public function copy(string $source, string $destination): self
    {
        $dir = dirname($destination);
        if (! is_dir($dir)) {
            $this->mkdir($dir);
        }

        if (! copy($source, $destination)) {
            throw new RuntimeException("Failed to copy: {$source} -> {$destination}");
        }

        return $this;
    }

    /**
     * Move/rename a file or directory.
     */
    public function move(string $source, string $destination): self
    {
        $dir = dirname($destination);
        if (! is_dir($dir)) {
            $this->mkdir($dir);
        }

        if (! rename($source, $destination)) {
            throw new RuntimeException("Failed to move: {$source} -> {$destination}");
        }

        return $this;
    }

    // --- Symlink Operations ---

    /**
     * Create a symbolic link.
     */
    public function symlink(string $target, string $link): self
    {
        if (is_link($link)) {
            unlink($link);
        }

        if (! symlink($target, $link)) {
            throw new RuntimeException("Failed to create symlink: {$link} -> {$target}");
        }

        return $this;
    }

    /**
     * Get the target of a symbolic link.
     */
    public function readLink(string $path): ?string
    {
        if (! is_link($path)) {
            return null;
        }

        return readlink($path) ?: null;
    }

    // --- Permission Operations ---

    /**
     * Change file/directory permissions.
     */
    public function chmod(string $path, int $mode): self
    {
        if (! chmod($path, $mode)) {
            throw new RuntimeException("Failed to chmod: {$path}");
        }

        return $this;
    }

    /**
     * Change owner of a file/directory.
     */
    public function chown(string $path, string|int $user): self
    {
        if (! chown($path, $user)) {
            throw new RuntimeException("Failed to chown: {$path}");
        }

        return $this;
    }

    /**
     * Change group of a file/directory.
     */
    public function chgrp(string $path, string|int $group): self
    {
        if (! chgrp($path, $group)) {
            throw new RuntimeException("Failed to chgrp: {$path}");
        }

        return $this;
    }

    // --- Utility ---

    /**
     * Get the home directory.
     */
    public function homeDir(): string
    {
        return (string) (getenv('HOME') ?: getenv('USERPROFILE') ?: '/root');
    }

    /**
     * Get the current user.
     */
    public function currentUser(): string
    {
        if (function_exists('posix_getpwuid')) {
            $info = posix_getpwuid(posix_getuid());
            if (is_array($info) && isset($info['name'])) {
                return $info['name'];
            }
        }

        return (string) getenv('USER') ?: 'root';
    }

    /**
     * Resolve a path to its real absolute path.
     */
    public function realPath(string $path): string
    {
        $real = realpath($path);

        return $real !== false ? $real : $path;
    }

    /**
     * Touch a file (create if not exists, update mtime).
     */
    public function touch(string $path, ?int $time = null): self
    {
        $dir = dirname($path);
        if (! is_dir($dir)) {
            $this->mkdir($dir);
        }

        if ($time !== null) {
            touch($path, $time);
        } else {
            touch($path);
        }

        return $this;
    }

    /**
     * Get file size in bytes.
     */
    public function fileSize(string $path): int
    {
        if (! is_file($path)) {
            return 0;
        }

        return (int) filesize($path);
    }

    /**
     * Get last modified time as Unix timestamp.
     */
    public function lastModified(string $path): int
    {
        if (! file_exists($path)) {
            return 0;
        }

        return (int) filemtime($path);
    }

    /**
     * Ensure a directory exists (create if not).
     */
    public function ensureDir(string $path, int $mode = 0755): self
    {
        if (! is_dir($path)) {
            $this->mkdir($path, $mode);
        }

        return $this;
    }

    /**
     * Ensure a file exists (create empty if not).
     */
    public function ensureFile(string $path): self
    {
        if (! is_file($path)) {
            $this->put($path, '');
        }

        return $this;
    }
}
