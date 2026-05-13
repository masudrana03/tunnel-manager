<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\MediaServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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

    public function thumbnail(Request $request): HttpResponse
    {
        $request->validate([
            'path' => 'required|string',
            'size' => 'integer|min:50|max:1000',
        ]);

        $dataUri = $this->mediaService->getThumbnail(
            $request->input('path'),
            (int) $request->input('size', 200)
        );

        // Parse data URI: data:<mime>;base64,<data>
        [$header, $encoded] = explode(',', $dataUri, 2);
        $semiPos = mb_strpos($header, ';');
        $contentType = $semiPos !== false ? mb_substr($header, 5, $semiPos - 5) : 'application/octet-stream';
        $binary = base64_decode($encoded, true);

        return response($binary !== false ? $binary : '', 200, [
            'Content-Type' => $contentType,
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function serve(Request $request): BinaryFileResponse
    {
        $request->validate(['path' => 'required|string']);

        $path = $request->input('path');
        $realPath = realpath($path);
        $mediaBase = realpath(storage_path('app/media'));

        abort_unless($realPath !== false && $mediaBase !== false && str_starts_with($realPath, $mediaBase), 403, 'Path not allowed');

        return response()->file($realPath, ['Cache-Control' => 'public, max-age=3600']);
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
