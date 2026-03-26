<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\MediaService;
use InvalidArgumentException;
use Tests\TestCase;

final class MediaServiceTest extends TestCase
{
    private MediaService $mediaService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mediaService = new MediaService();
    }

    public function test_index_directories_with_non_existent_path(): void
    {
        $result = $this->mediaService->indexDirectories(['/non/existent/path']);

        $this->assertArrayHasKey('count', $result);
        $this->assertEquals(0, $result['count']);
    }

    public function test_get_thumbnail_throws_exception_for_non_existent_file(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->mediaService->getThumbnail('/non/existent/file.jpg');
    }

    public function test_get_media_metadata_throws_exception_for_non_existent_file(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->mediaService->getMediaMetadata('/non/existent/file.jpg');
    }
}
