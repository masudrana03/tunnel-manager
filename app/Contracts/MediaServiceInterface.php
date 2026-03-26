<?php

declare(strict_types=1);

namespace App\Contracts;

interface MediaServiceInterface
{
    /**
     * Index directories for media files
     *
     * @param  array<string>  $paths
     * @return array<string, int>
     */
    public function indexDirectories(array $paths): array;

    /**
     * Search media files
     *
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    public function searchMedia(string $query, array $filters = []): array;

    /**
     * Get thumbnail for media file
     */
    public function getThumbnail(string $path, int $size = 200): string;

    /**
     * Get media metadata
     *
     * @return array<string, mixed>
     */
    public function getMediaMetadata(string $path): array;

    /**
     * Delete media file
     */
    public function deleteMedia(string $path): void;
}
