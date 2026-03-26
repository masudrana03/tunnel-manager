<?php

declare(strict_types=1);

namespace App\Contracts;

interface FileServiceInterface
{
    /**
     * List all files and directories in a path.
     *
     * @return array<int, array{name: string, path: string, type: string, size: int, modified: string}>
     */
    public function listDirectory(string $path): array;

    /**
     * Organize files by type (image, video, audio, document, etc.).
     *
     * @return array<string, array<int, string>>
     */
    public function organizeByType(string $path, bool $dryRun = true): array;

    /**
     * Organize files by name (A-Z folders).
     *
     * @return array<string, array<int, string>>
     */
    public function organizeByName(string $path, bool $dryRun = true): array;

    /**
     * Organize files by date (year/month folders).
     *
     * @return array<string, array<int, string>>
     */
    public function organizeByDate(string $path, bool $dryRun = true): array;

    /**
     * Get file type category based on extension.
     */
    public function getFileType(string $filename): string;

    /**
     * Get file statistics for a directory.
     *
     * @return array{total_files: int, total_size: int, file_types: array<string, int>}
     */
    public function getFileStats(string $path): array;

    /**
     * Create a new directory.
     */
    public function createDirectory(string $path, string $name): void;

    /**
     * Move an item to a new location.
     */
    public function moveItem(string $source, string $destination): void;

    /**
     * Copy an item to a new location.
     */
    public function copyItem(string $source, string $destination): void;

    /**
     * Delete an item (file or directory).
     */
    public function deleteItem(string $path): void;
}
