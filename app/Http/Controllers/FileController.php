<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\FileServiceInterface;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class FileController extends Controller
{
    public function __construct(
        private readonly FileServiceInterface $fileService,
    ) {}

    public function index(): Response
    {
        $home = getenv('HOME') ?: '/root';

        return Inertia::render('files/index', [
            'initialPath' => $home,
        ]);
    }

    /**
     * @return array{path: string, items: array<int, array{name: string, path: string, type: string, size: int, modified: string}>, stats: array{total_files: int, total_size: int, file_types: array<string, int>}}|array{error: string, items: array<empty, empty>}
     */
    public function browse(Request $request): array
    {
        $path = $request->input('path', getenv('HOME') ?: '/root');

        if (! is_dir($path)) {
            return [
                'error' => 'Directory not found',
                'items' => [],
            ];
        }

        try {
            $items = $this->fileService->listDirectory($path);
            $stats = $this->fileService->getFileStats($path);

            return [
                'path' => $path,
                'items' => $items,
                'stats' => $stats,
            ];
        } catch (Exception $e) {
            return [
                'error' => $e->getMessage(),
                'items' => [],
            ];
        }
    }

    /**
     * @return array{success: true, dry_run: bool, groups: array<string, array<int, string>>, total_files: int}|array{success: false, error: string}
     */
    public function organize(Request $request): array
    {
        $request->validate([
            'path' => 'required|string',
            'method' => 'required|in:type,name,date',
            'dry_run' => 'boolean',
        ]);

        $path = $request->input('path');
        /** @var 'type'|'name'|'date' $method */
        $method = $request->input('method');
        $dryRun = $request->boolean('dry_run', true);

        try {
            $result = match ($method) {
                'type' => $this->fileService->organizeByType($path, $dryRun),
                'name' => $this->fileService->organizeByName($path, $dryRun),
                'date' => $this->fileService->organizeByDate($path, $dryRun),
            };

            return [
                'success' => true,
                'dry_run' => $dryRun,
                'groups' => $result,
                'total_files' => array_sum(array_map('count', $result)),
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function createFolder(Request $request): RedirectResponse
    {
        $request->validate([
            'path' => 'required|string',
            'name' => 'required|string|min:1|max:255',
        ]);

        try {
            $this->fileService->createDirectory(
                $request->input('path'),
                $request->input('name'),
            );

            return redirect()->back()->with('success', 'Folder created successfully');
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function move(Request $request): RedirectResponse
    {
        $request->validate([
            'source' => 'required|string',
            'destination' => 'required|string',
        ]);

        try {
            $this->fileService->moveItem(
                $request->input('source'),
                $request->input('destination'),
            );

            return redirect()->back()->with('success', 'Item moved successfully');
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function copy(Request $request): RedirectResponse
    {
        $request->validate([
            'source' => 'required|string',
            'destination' => 'required|string',
        ]);

        try {
            $this->fileService->copyItem(
                $request->input('source'),
                $request->input('destination'),
            );

            return redirect()->back()->with('success', 'Item copied successfully');
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function delete(Request $request): RedirectResponse
    {
        $request->validate([
            'path' => 'required|string',
        ]);

        try {
            $this->fileService->deleteItem($request->input('path'));

            return redirect()->back()->with('success', 'Item deleted successfully');
        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    private function validatePath(string $path): string
    {
        $real = realpath($path);
        abort_unless($real !== false, 403, 'Invalid path');

        return $real;
    }
}
