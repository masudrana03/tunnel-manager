<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\MediaServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class MediaController extends Controller
{
    public function __construct(
        private readonly MediaServiceInterface $mediaService
    ) {}

    public function index(): Response
    {
        return Inertia::render('media/gallery');
    }

    public function scan(Request $request): JsonResponse
    {
        $request->validate([
            'paths' => 'required|array',
            'paths.*' => 'string',
        ]);

        $results = $this->mediaService->indexDirectories($request->input('paths', []));

        return response()->json([
            'success' => true,
            'message' => "Indexed {$results['count']} media files ({$results['images']} images, {$results['videos']} videos)",
            'count' => $results['count'],
            'images' => $results['images'],
            'videos' => $results['videos'],
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function search(Request $request): array
    {
        $query = $request->input('query', '');
        $filters = $request->only(['type', 'date_from', 'date_to', 'folder']);

        return $this->mediaService->searchMedia($query, $filters);
    }

    public function thumbnail(Request $request): string
    {
        $request->validate([
            'path' => 'required|string',
            'size' => 'integer|min:50|max:1000',
        ]);

        return $this->mediaService->getThumbnail(
            $request->input('path'),
            (int) $request->input('size', 200)
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function view(Request $request): array
    {
        $request->validate([
            'path' => 'required|string',
        ]);

        return $this->mediaService->getMediaMetadata($request->input('path'));
    }

    public function refreshCache(Request $request): JsonResponse
    {
        $request->validate([
            'paths' => 'required|array',
            'paths.*' => 'string',
        ]);

        $results = $this->mediaService->indexDirectories($request->input('paths', []));

        return response()->json([
            'success' => true,
            'message' => "Refreshed cache: {$results['count']} media files",
            'count' => $results['count'],
            'images' => $results['images'],
            'videos' => $results['videos'],
        ]);
    }
}
