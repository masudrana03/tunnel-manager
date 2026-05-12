<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\ValetEditorServiceInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SupraEditorController extends Controller
{
    public function __construct(
        private readonly ValetEditorServiceInterface $editor,
    ) {}

    public function open(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'path' => 'required|string',
            'editor' => 'required|string|in:code,subl,atom,phpstorm',
        ]);

        try {
            $this->editor->openInEditor($validated['path'], $validated['editor']);

            return response()->json([
                'success' => true,
                'message' => 'Opened in editor successfully.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function editors(): JsonResponse
    {
        return response()->json([
            'editors' => $this->editor->getAvailableEditors(),
            'default' => $this->editor->getDefaultEditor(),
        ]);
    }

    public function setDefault(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'editor' => 'required|string|in:code,subl,atom,phpstorm',
        ]);

        try {
            $this->editor->setDefaultEditor($validated['editor']);

            return response()->json([
                'success' => true,
                'message' => 'Default editor updated.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
