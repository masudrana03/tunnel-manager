<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MediaCache;
use App\Models\User;
use App\Services\MediaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

final class MediaServiceTest extends TestCase
{
    use RefreshDatabase;

    private const PICTURES_PATH = '/home/fatboy/Pictures';

    private const TOTAL_COUNT = 92;

    private const IMAGE_COUNT = 92;

    private const VIDEO_COUNT = 0;

    private const PNG_COUNT = 46;

    private const JPG_COUNT = 46;

    private const FILENAME_2024_COUNT = 32;

    private MediaService $mediaService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mediaService = new MediaService();
    }

    // ─── Service: non-existent path ──────────────────────────────────────────

    public function test_index_non_existent_path_returns_zero(): void
    {
        $result = $this->mediaService->indexDirectories(['/non/existent/path']);

        $this->assertEquals(0, $result['count']);
        $this->assertEquals(0, $result['images']);
        $this->assertEquals(0, $result['videos']);
        $this->assertDatabaseCount('media_cache', 0);
    }

    // ─── Service: Pictures folder scan ───────────────────────────────────────

    public function test_index_pictures_folder_returns_correct_totals(): void
    {
        $result = $this->mediaService->indexDirectories([self::PICTURES_PATH]);

        $this->assertEquals(self::TOTAL_COUNT, $result['count']);
        $this->assertEquals(self::IMAGE_COUNT, $result['images']);
        $this->assertEquals(self::VIDEO_COUNT, $result['videos']);
        $this->assertEquals($result['count'], $result['images'] + $result['videos']);
    }

    public function test_index_pictures_folder_persists_records_to_database(): void
    {
        $this->mediaService->indexDirectories([self::PICTURES_PATH]);

        $this->assertDatabaseCount('media_cache', self::TOTAL_COUNT);
    }

    public function test_indexed_records_have_required_fields(): void
    {
        $this->mediaService->indexDirectories([self::PICTURES_PATH]);

        $record = MediaCache::first();

        $this->assertNotNull($record);
        $this->assertNotEmpty($record->path);
        $this->assertNotEmpty($record->filename);
        $this->assertNotEmpty($record->directory);
        $this->assertContains($record->type, ['image', 'video']);
        $this->assertNotEmpty($record->extension);
        $this->assertGreaterThan(0, $record->size);
    }

    public function test_indexed_records_have_correct_type_distribution(): void
    {
        $this->mediaService->indexDirectories([self::PICTURES_PATH]);

        $this->assertEquals(self::IMAGE_COUNT, MediaCache::where('type', 'image')->count());
        $this->assertEquals(self::VIDEO_COUNT, MediaCache::where('type', 'video')->count());
    }

    public function test_indexed_records_have_correct_extension_distribution(): void
    {
        $this->mediaService->indexDirectories([self::PICTURES_PATH]);

        $pngCount = MediaCache::where('extension', 'png')->count();
        $jpgCount = MediaCache::where('extension', 'jpg')
            ->orWhere('extension', 'jpeg')
            ->count();

        $this->assertEquals(self::PNG_COUNT, $pngCount);
        $this->assertEquals(self::JPG_COUNT, $jpgCount);
    }

    public function test_rescanning_same_directory_does_not_duplicate_records(): void
    {
        $this->mediaService->indexDirectories([self::PICTURES_PATH]);
        $this->mediaService->indexDirectories([self::PICTURES_PATH]);

        $this->assertDatabaseCount('media_cache', self::TOTAL_COUNT);
    }

    public function test_each_record_has_unique_path(): void
    {
        $this->mediaService->indexDirectories([self::PICTURES_PATH]);

        $uniquePaths = MediaCache::distinct('path')->count('path');

        $this->assertEquals(self::TOTAL_COUNT, $uniquePaths);
    }

    // ─── Service: search ─────────────────────────────────────────────────────

    public function test_search_with_empty_query_returns_all_media(): void
    {
        $this->mediaService->indexDirectories([self::PICTURES_PATH]);

        $results = $this->mediaService->searchMedia('');

        $this->assertCount(self::TOTAL_COUNT, $results);
    }

    public function test_search_filters_by_image_type(): void
    {
        $this->mediaService->indexDirectories([self::PICTURES_PATH]);

        $results = $this->mediaService->searchMedia('', ['type' => 'image']);

        $this->assertCount(self::IMAGE_COUNT, $results);
        foreach ($results as $item) {
            $this->assertEquals('image', $item['type']);
        }
    }

    public function test_search_filters_by_video_type_returns_empty(): void
    {
        $this->mediaService->indexDirectories([self::PICTURES_PATH]);

        $results = $this->mediaService->searchMedia('', ['type' => 'video']);

        $this->assertCount(self::VIDEO_COUNT, $results);
    }

    public function test_search_by_filename_returns_matching_files(): void
    {
        $this->mediaService->indexDirectories([self::PICTURES_PATH]);

        $results = $this->mediaService->searchMedia('2024');

        $this->assertCount(self::FILENAME_2024_COUNT, $results);
        foreach ($results as $item) {
            $this->assertStringContainsStringIgnoringCase('2024', $item['filename']);
        }
    }

    public function test_search_by_nonexistent_filename_returns_empty(): void
    {
        $this->mediaService->indexDirectories([self::PICTURES_PATH]);

        $results = $this->mediaService->searchMedia('xyzzy_no_such_file_12345');

        $this->assertCount(0, $results);
    }

    // ─── Service: metadata ───────────────────────────────────────────────────

    public function test_get_thumbnail_throws_for_non_existent_file(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->mediaService->getThumbnail('/non/existent/file.jpg');
    }

    public function test_get_media_metadata_throws_for_non_existent_file(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->mediaService->getMediaMetadata('/non/existent/file.jpg');
    }

    public function test_get_media_metadata_returns_correct_structure(): void
    {
        $this->mediaService->indexDirectories([self::PICTURES_PATH]);

        $record = MediaCache::where('type', 'image')->first();
        $this->assertNotNull($record);

        $metadata = $this->mediaService->getMediaMetadata($record->path);

        $this->assertArrayHasKey('path', $metadata);
        $this->assertArrayHasKey('filename', $metadata);
        $this->assertArrayHasKey('directory', $metadata);
        $this->assertArrayHasKey('type', $metadata);
        $this->assertArrayHasKey('extension', $metadata);
        $this->assertArrayHasKey('size', $metadata);
        $this->assertEquals($record->path, $metadata['path']);
        $this->assertEquals('image', $metadata['type']);
    }

    // ─── HTTP endpoint ────────────────────────────────────────────────────────

    public function test_scan_endpoint_returns_json_structure(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/media/scan', [
            'paths' => [self::PICTURES_PATH],
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['success', 'message', 'count', 'images', 'videos'])
            ->assertJson(['success' => true]);
    }

    public function test_scan_endpoint_returns_correct_counts(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/media/scan', [
            'paths' => [self::PICTURES_PATH],
        ]);

        $response->assertJson([
            'count' => self::TOTAL_COUNT,
            'images' => self::IMAGE_COUNT,
            'videos' => self::VIDEO_COUNT,
        ]);
    }

    public function test_scan_endpoint_persists_to_database(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/media/scan', [
            'paths' => [self::PICTURES_PATH],
        ]);

        $this->assertDatabaseCount('media_cache', self::TOTAL_COUNT);
    }

    public function test_scan_endpoint_requires_paths(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/media/scan', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['paths']);
    }

    public function test_scan_endpoint_with_non_existent_path_returns_zero(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/media/scan', [
            'paths' => ['/non/existent/path'],
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true, 'count' => 0]);
    }

    public function test_search_endpoint_returns_all_after_scan(): void
    {
        $user = User::factory()->create();
        $this->mediaService->indexDirectories([self::PICTURES_PATH]);

        $response = $this->actingAs($user)->getJson('/media/search');

        $response->assertStatus(200);
        $this->assertCount(self::TOTAL_COUNT, $response->json());
    }

    public function test_search_endpoint_filters_by_type(): void
    {
        $user = User::factory()->create();
        $this->mediaService->indexDirectories([self::PICTURES_PATH]);

        $response = $this->actingAs($user)->getJson('/media/search?type=image');

        $response->assertStatus(200);
        $this->assertCount(self::IMAGE_COUNT, $response->json());
    }
}
