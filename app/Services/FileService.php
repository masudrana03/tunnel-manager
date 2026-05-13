<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\FileServiceInterface;
use RuntimeException;
use Symfony\Component\Process\Process;

class FileService implements FileServiceInterface
{
    /**
     * @return array<int, array{name: string, path: string, type: string, size: int, modified: string}>
     */
    public function listDirectory(string $path): array
    {
        if (! is_dir($path)) {
            throw new RuntimeException("Directory not found: {$path}");
        }

        $items = [];
        $files = scandir($path);

        if ($files === false) {
            return [];
        }

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $fullPath = $path.'/'.$file;
            $type = is_dir($fullPath) ? 'directory' : 'file';
            $mtime = filemtime($fullPath);

            if ($mtime === false) {
                continue;
            }

            $size = is_dir($fullPath) ? 0 : filesize($fullPath);

            if ($size === false && ! is_dir($fullPath)) {
                continue;
            }

            $items[] = [
                'name' => $file,
                'path' => $fullPath,
                'type' => $type,
                'size' => (int) $size,
                'modified' => date('Y-m-d H:i:s', $mtime),
            ];
        }

        // Sort by name, directories first
        usort($items, function ($a, $b) {
            if ($a['type'] === $b['type']) {
                return strcasecmp($a['name'], $b['name']);
            }

            return $a['type'] === 'directory' ? -1 : 1;
        });

        return $items;
    }

    public function getFileType(string $filename): string
    {
        $ext = mb_strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        return match ($ext) {
            'jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico', 'bmp', 'tiff' => 'image',
            'mp4', 'mov', 'avi', 'mkv', 'webm', 'flv', 'wmv' => 'video',
            'mp3', 'wav', 'flac', 'ogg', 'm4a', 'aac', 'wma' => 'audio',
            'pdf' => 'pdf',
            'doc', 'docx' => 'document',
            'xls', 'xlsx', 'csv' => 'spreadsheet',
            'ppt', 'pptx' => 'presentation',
            'zip', 'tar', 'gz', 'rar', '7z', 'bz2' => 'archive',
            'js', 'ts', 'jsx', 'tsx', 'php', 'py', 'rb', 'go', 'rs', 'java', 'c', 'cpp', 'h', 'cs', 'swift', 'kt' => 'code',
            'txt', 'md', 'json', 'yaml', 'yml', 'xml', 'toml', 'ini', 'cfg', 'conf' => 'text',
            'html', 'htm', 'css', 'scss', 'sass', 'less' => 'web',
            default => 'other',
        };
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function organizeByType(string $path, bool $dryRun = true): array
    {
        if (! is_dir($path)) {
            throw new RuntimeException("Directory not found: {$path}");
        }

        $files = scandir($path);

        if ($files === false) {
            return [];
        }

        $groups = [];

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $fullPath = $path.'/'.$file;

            if (is_dir($fullPath)) {
                continue;
            }

            $type = $this->getFileType($file);
            $groups[$type][] = $file;
        }

        if (! $dryRun) {
            foreach ($groups as $type => $files) {
                $dir = $path.'/'.$type;

                if (! is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }

                foreach ($files as $file) {
                    $source = $path.'/'.$file;
                    $destination = $dir.'/'.$file;

                    if (! rename($source, $destination)) {
                        throw new RuntimeException("Failed to move {$source} to {$destination}");
                    }
                }
            }
        }

        return $groups;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function organizeByName(string $path, bool $dryRun = true): array
    {
        if (! is_dir($path)) {
            throw new RuntimeException("Directory not found: {$path}");
        }

        $files = scandir($path);

        if ($files === false) {
            return [];
        }

        $groups = [];

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $fullPath = $path.'/'.$file;

            if (is_dir($fullPath)) {
                continue;
            }

            $firstChar = mb_strtoupper(mb_substr($file, 0, 1));

            if (! preg_match('/[A-Z]/', $firstChar)) {
                $firstChar = '0-9';
            }

            $groups[$firstChar][] = $file;
        }

        if (! $dryRun) {
            foreach ($groups as $char => $files) {
                $dir = $path.'/'.$char;

                if (! is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }

                foreach ($files as $file) {
                    $source = $path.'/'.$file;
                    $destination = $dir.'/'.$file;

                    if (! rename($source, $destination)) {
                        throw new RuntimeException("Failed to move {$source} to {$destination}");
                    }
                }
            }
        }

        return $groups;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function organizeByDate(string $path, bool $dryRun = true): array
    {
        if (! is_dir($path)) {
            throw new RuntimeException("Directory not found: {$path}");
        }

        $files = scandir($path);

        if ($files === false) {
            return [];
        }

        $groups = [];

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $fullPath = $path.'/'.$file;

            if (is_dir($fullPath)) {
                continue;
            }

            $timestamp = filemtime($fullPath);

            if ($timestamp === false) {
                continue;
            }

            $yearMonth = date('Y/m', $timestamp);

            $groups[$yearMonth][] = $file;
        }

        if (! $dryRun) {
            foreach ($groups as $yearMonth => $files) {
                $dir = $path.'/'.$yearMonth;

                if (! is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }

                foreach ($files as $file) {
                    $source = $path.'/'.$file;
                    $destination = $dir.'/'.$file;

                    if (! rename($source, $destination)) {
                        throw new RuntimeException("Failed to move {$source} to {$destination}");
                    }
                }
            }
        }

        return $groups;
    }

    /**
     * @return array{total_files: int, total_size: int, file_types: array<string, int>}
     */
    public function getFileStats(string $path): array
    {
        if (! is_dir($path)) {
            throw new RuntimeException("Directory not found: {$path}");
        }

        $files = scandir($path);

        if ($files === false) {
            return ['total_files' => 0, 'total_size' => 0, 'file_types' => []];
        }

        $totalFiles = 0;
        $totalSize = 0;
        $fileTypes = [];

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $fullPath = $path.'/'.$file;

            if (is_dir($fullPath)) {
                continue;
            }

            $totalFiles++;
            $size = filesize($fullPath);
            $totalSize += $size !== false ? $size : 0;

            $type = $this->getFileType($file);
            $fileTypes[$type] = ($fileTypes[$type] ?? 0) + 1;
        }

        return [
            'total_files' => $totalFiles,
            'total_size' => $totalSize,
            'file_types' => $fileTypes,
        ];
    }

    public function createDirectory(string $path, string $name): void
    {
        $fullPath = $path.'/'.$name;

        if (! is_dir($path)) {
            throw new RuntimeException("Parent directory not found: {$path}");
        }

        if (is_dir($fullPath)) {
            throw new RuntimeException("Directory already exists: {$fullPath}");
        }

        if (! mkdir($fullPath, 0755) && ! is_dir($fullPath)) {
            throw new RuntimeException("Failed to create directory: {$fullPath}");
        }
    }

    public function moveItem(string $source, string $destination): void
    {
        if (! file_exists($source)) {
            throw new RuntimeException("Source not found: {$source}");
        }

        $destDir = dirname($destination);

        if (! is_dir($destDir)) {
            throw new RuntimeException("Destination directory not found: {$destDir}");
        }

        if (! rename($source, $destination)) {
            throw new RuntimeException("Failed to move {$source} to {$destination}");
        }
    }

    public function copyItem(string $source, string $destination): void
    {
        if (! file_exists($source)) {
            throw new RuntimeException("Source not found: {$source}");
        }

        $destDir = dirname($destination);

        if (! is_dir($destDir)) {
            throw new RuntimeException("Destination directory not found: {$destDir}");
        }

        if (is_dir($source)) {
            $process = new Process(['cp', '-r', $source, $destination]);
            $process->run();

            if (! $process->isSuccessful()) {
                throw new RuntimeException("Failed to copy directory: {$process->getErrorOutput()}");
            }
        } else {
            if (! copy($source, $destination)) {
                throw new RuntimeException("Failed to copy file from {$source} to {$destination}");
            }
        }
    }

    public function deleteItem(string $path): void
    {
        if (! file_exists($path)) {
            throw new RuntimeException("Item not found: {$path}");
        }

        if (is_dir($path)) {
            $process = new Process(['rm', '-rf', $path]);
            $process->run();

            if (! $process->isSuccessful()) {
                throw new RuntimeException("Failed to delete directory: {$process->getErrorOutput()}");
            }
        } else {
            if (! unlink($path)) {
                throw new RuntimeException("Failed to delete file: {$path}");
            }
        }
    }
}
