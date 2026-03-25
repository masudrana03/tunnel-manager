<?php

declare(strict_types=1);

namespace App\Contracts;

interface ValetEditorServiceInterface
{
    /**
     * Open a project directory in the specified editor.
     */
    public function openInEditor(string $path, string $editor): void;

    /**
     * Get list of available editors installed on the system.
     *
     * @return array<string, array{name: string, command: string, installed: bool}>
     */
    public function getAvailableEditors(): array;

    /**
     * Get the user's default preferred editor.
     */
    public function getDefaultEditor(): ?string;

    /**
     * Set the user's default preferred editor.
     */
    public function setDefaultEditor(string $editor): void;
}
