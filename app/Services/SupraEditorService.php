<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\SupraEditorServiceInterface;
use App\Services\Native\EditorService;

final class SupraEditorService implements SupraEditorServiceInterface
{
    public function __construct(
        private readonly EditorService $editor,
    ) {}

    public function openInEditor(string $path, string $editor): void
    {
        $this->editor->openInEditor($path, $editor);
    }

    public function getAvailableEditors(): array
    {
        return $this->editor->getAvailableEditors();
    }

    public function getDefaultEditor(): ?string
    {
        return $this->editor->getDefaultEditor();
    }

    public function setDefaultEditor(string $editor): void
    {
        $this->editor->setDefaultEditor($editor);
    }
}
