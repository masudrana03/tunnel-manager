<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\MediaServiceInterface;
use App\Models\MediaCache;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Process\Process;

final class MediaService implements MediaServiceInterface
{
    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'];

    private const VIDEO_EXTENSIONS = ['mp4', 'mov', 'avi', 'mkv', 'webm', 'flv', 'wmv'];

    /**
     * @var array<int, array<string, mixed>>
     */
    private array $indexedFiles = [];

    /**
     * @return array<string, int>
     */
    public function indexDirectories(array $paths): array
    {
        $this->indexedFiles = [];
        $count = 0;

        foreach ($paths as $path) {
            if (! is_dir($path)) {
                Log::warning("Directory not found: {$path}");

                continue;
            }

            $this->scanDirectory($path);
        }

        // Bulk insert into database
        if (! empty($this->indexedFiles)) {
            DB::transaction(function () use (&$count) {
                foreach ($this->indexedFiles as $media) {
                    MediaCache::updateOrCreate(
                        ['path' => $media['path']],
                        $media
                    );
                    $count++;
                }
            });
        }

        return [
            'count' => $count,
            'images' => collect($this->indexedFiles)->where('type', 'image')->count(),
            'videos' => collect($this->indexedFiles)->where('type', 'video')->count(),
        ];
    }

    public function searchMedia(string $query, array $filters = []): array
    {
        $queryBuilder = MediaCache::query();

        // Search by filename
        if ($query !== '') {
            $queryBuilder->where('filename', 'like', "%{$query}%");
        }

        // Filter by type
        if (isset($filters['type']) && in_array($filters['type'], ['image', 'video'], true)) {
            $queryBuilder->where('type', $filters['type']);
        }

        // Filter by date range
        if (isset($filters['date_from'])) {
            $queryBuilder->where('taken_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $queryBuilder->where('taken_at', '<=', $filters['date_to']);
        }

        // Filter by folder
        if (isset($filters['folder'])) {
            $queryBuilder->where('directory', 'like', "%{$filters['folder']}%");
        }

        return $queryBuilder
            ->orderBy('taken_at', 'desc')
            ->orderBy('created_at', 'desc')
            ->get()
            ->toArray();
    }

    public function getThumbnail(string $path, int $size = 200): string
    {
        if (! file_exists($path)) {
            throw new InvalidArgumentException("File not found: {$path}");
        }

        $media = MediaCache::where('path', $path)->firstOrFail();

        if ($media->type === 'video') {
            // For videos, return a placeholder or first frame
            return $this->generateVideoThumbnail($path, $size);
        }

        return $this->generateImageThumbnail($path, $size);
    }

    public function getMediaMetadata(string $path): array
    {
        if (! file_exists($path)) {
            throw new InvalidArgumentException("File not found: {$path}");
        }

        $media = MediaCache::where('path', $path)->firstOrFail();

        return [
            'path' => $media->path,
            'filename' => $media->filename,
            'directory' => $media->directory,
            'type' => $media->type,
            'extension' => $media->extension,
            'size' => $media->size,
            'width' => $media->width,
            'height' => $media->height,
            'taken_at' => $media->taken_at?->format('Y-m-d H:i:s'),
            'exif' => $media->exif,
        ];
    }

    public function deleteMedia(string $path): void
    {
        if (! file_exists($path)) {
            throw new InvalidArgumentException("File not found: {$path}");
        }

        if (unlink($path) === false) {
            throw new RuntimeException("Failed to delete file: {$path}");
        }

        MediaCache::where('path', $path)->delete();
    }

    private function scanDirectory(string $path): void
    {
        $items = scandir($path);

        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $fullPath = $path.'/'.$item;

            if (is_dir($fullPath)) {
                $this->scanDirectory($fullPath);
            } elseif (is_file($fullPath)) {
                $this->processFile($fullPath);
            }
        }
    }

    private function processFile(string $path): void
    {
        $extension = mb_strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (! in_array($extension, [...self::IMAGE_EXTENSIONS, ...self::VIDEO_EXTENSIONS], true)) {
            return;
        }

        $type = in_array($extension, self::IMAGE_EXTENSIONS, true) ? 'image' : 'video';

        $mediaData = [
            'path' => $path,
            'filename' => basename($path),
            'directory' => dirname($path),
            'type' => $type,
            'extension' => $extension,
            'size' => filesize($path),
            'width' => null,
            'height' => null,
            'taken_at' => null,
            'exif' => null,
        ];

        if ($type === 'image') {
            $this->extractImageMetadata($path, $mediaData);
        } elseif ($type === 'video') {
            $this->extractVideoMetadata($path, $mediaData);
        }

        $this->indexedFiles[] = $mediaData;
    }

    /**
     * @param  array<string, mixed>  $mediaData
     */
    private function extractImageMetadata(string $path, array &$mediaData): void
    {
        try {
            if (function_exists('exif_read_data')) {
                $exif = @exif_read_data($path);

                if ($exif !== false) {
                    $mediaData['exif'] = $this->sanitizeExif($exif);

                    if (isset($exif['FileDateTime'])) {
                        $timestamp = is_int($exif['FileDateTime']) ? $exif['FileDateTime'] : (int) $exif['FileDateTime'];
                        $mediaData['taken_at'] = date('Y-m-d H:i:s', $timestamp);
                    }

                    if (isset($exif['DateTimeOriginal'])) {
                        $mediaData['taken_at'] = $exif['DateTimeOriginal'];
                    }
                }
            }

            // Get image dimensions
            $imageInfo = @getimagesize($path);
            if ($imageInfo !== false) {
                $mediaData['width'] = $imageInfo[0];
                $mediaData['height'] = $imageInfo[1];
            }
        } catch (Exception $e) {
            Log::warning("Failed to extract EXIF from {$path}: ".$e->getMessage());
        }
    }

    /**
     * @param  array<string, mixed>  $mediaData
     */
    private function extractVideoMetadata(string $path, array &$mediaData): void
    {
        try {
            // Use ffprobe if available
            $process = new Process(['ffprobe', '-v', 'error', '-select_streams', 'v:0', '-show_entries', 'stream=width,height', '-of', 'csv=s=x:p=0', $path]);
            $process->run();

            if ($process->isSuccessful()) {
                $output = trim($process->getOutput());
                $dimensions = explode('x', $output);
                if (count($dimensions) === 2) {
                    $mediaData['width'] = (int) $dimensions[0];
                    $mediaData['height'] = (int) $dimensions[1];
                }
            }

            // Get file modification time as fallback for taken_at
            $mtime = filemtime($path);
            if ($mtime !== false) {
                $mediaData['taken_at'] = date('Y-m-d H:i:s', $mtime);
            }
        } catch (Exception $e) {
            Log::warning("Failed to extract video metadata from {$path}: ".$e->getMessage());
            $mtime = filemtime($path);
            if ($mtime !== false) {
                $mediaData['taken_at'] = date('Y-m-d H:i:s', $mtime);
            }
        }
    }

    private function generateImageThumbnail(string $path, int $size): string
    {
        try {
            $imageInfo = getimagesize($path);
            if ($imageInfo === false) {
                throw new RuntimeException('Failed to get image info');
            }

            $width = $imageInfo[0];
            $height = $imageInfo[1];
            $type = $imageInfo[2];

            // Calculate new dimensions maintaining aspect ratio
            $ratio = min($size / $width, $size / $height);
            $newWidth = max(1, (int) ($width * $ratio));
            $newHeight = max(1, (int) ($height * $ratio));

            $image = match ($type) {
                IMAGETYPE_JPEG => imagecreatefromjpeg($path),
                IMAGETYPE_PNG => imagecreatefrompng($path),
                IMAGETYPE_GIF => imagecreatefromgif($path),
                IMAGETYPE_WEBP => imagecreatefromwebp($path),
                default => false,
            };

            if ($image === false) {
                throw new RuntimeException('Failed to create image from source');
            }

            $thumbnail = imagecreatetruecolor($newWidth, $newHeight);
            if ($thumbnail === false) {
                throw new RuntimeException('Failed to create thumbnail');
            }

            $copyResult = imagecopyresampled($thumbnail, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            if ($copyResult === false) {
                throw new RuntimeException('Failed to resample image');
            }

            ob_start();
            $jpegResult = imagejpeg($thumbnail, null, 85);
            if ($jpegResult === false) {
                ob_end_clean();
                throw new RuntimeException('Failed to generate JPEG');
            }
            $imageData = ob_get_clean();

            if ($imageData === false) {
                throw new RuntimeException('Failed to get image data');
            }

            imagedestroy($image);
            imagedestroy($thumbnail);

            $encoded = base64_encode($imageData);

            return 'data:image/jpeg;base64,'.$encoded;
        } catch (Exception $e) {
            Log::error("Failed to generate thumbnail for {$path}: ".$e->getMessage());

            // Return placeholder SVG
            return $this->getPlaceholderThumbnail();
        }
    }

    private function generateVideoThumbnail(string $path, int $size): string
    {
        // For videos, return a play icon overlay on placeholder
        return $this->getVideoThumbnail();
    }

    /**
     * @param  array<string, mixed>  $exif
     * @return array<string, mixed>
     */
    private function sanitizeExif(array $exif): array
    {
        $result = [];

        foreach ($exif as $key => $value) {
            if (is_array($value)) {
                $result[$key] = $this->sanitizeExif($value);
            } elseif (is_string($value) && mb_check_encoding($value, 'UTF-8')) {
                $result[$key] = $value;
            } elseif (! is_string($value)) {
                $result[$key] = $value;
            }
            // Binary / non-UTF-8 strings are dropped
        }

        return $result;
    }

    private function getPlaceholderThumbnail(): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>');
    }

    private function getVideoThumbnail(): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="5 3 19 12 5 21 5 3"/></svg>');
    }
}
