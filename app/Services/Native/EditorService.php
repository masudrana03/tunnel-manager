<?php

declare(strict_types=1);

namespace App\Services\Native;

use RuntimeException;
use Symfony\Component\Process\Process;

final class EditorService
{
    private const EDITORS = [
        'code' => ['name' => 'VS Code', 'command' => 'code'],
        'subl' => ['name' => 'Sublime Text', 'command' => 'subl'],
        'atom' => ['name' => 'Atom', 'command' => 'atom'],
        'phpstorm' => ['name' => 'PHPStorm', 'command' => 'phpstorm'],
    ];

    public function openInEditor(string $path, string $editor): void
    {
        if (! is_dir($path)) {
            throw new RuntimeException("Directory does not exist: {$path}");
        }

        if (! isset(self::EDITORS[$editor])) {
            throw new RuntimeException("Unknown editor: {$editor}");
        }

        $command = self::EDITORS[$editor]['command'];

        $process = new Process([$command, $path]);
        $process->setTimeout(10);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException(
                "Failed to open editor: {$process->getErrorOutput()}"
            );
        }
    }

    public function getAvailableEditors(): array
    {
        $editors = [];

        foreach (self::EDITORS as $key => $editor) {
            $installed = $this->isEditorInstalled($editor['command']);
            $editors[$key] = [
                'name' => $editor['name'],
                'command' => $editor['command'],
                'installed' => $installed,
            ];
        }

        return $editors;
    }

    public function getDefaultEditor(): ?string
    {
        $envEditor = getenv('SUPRA_EDITOR');
        if ($envEditor && isset(self::EDITORS[$envEditor])) {
            return $envEditor;
        }

        if ($this->isEditorInstalled('code')) {
            return 'code';
        }

        if ($this->isEditorInstalled('subl')) {
            return 'subl';
        }

        if ($this->isEditorInstalled('atom')) {
            return 'atom';
        }

        if ($this->isEditorInstalled('phpstorm')) {
            return 'phpstorm';
        }

        return null;
    }

    public function setDefaultEditor(string $editor): void
    {
        if (! isset(self::EDITORS[$editor])) {
            throw new RuntimeException("Unknown editor: {$editor}");
        }

        putenv("SUPRA_EDITOR={$editor}");
    }

    private function isEditorInstalled(string $command): bool
    {
        $process = new Process(['which', $command]);
        $process->setTimeout(5);
        $process->run();

        return $process->isSuccessful();
    }
}
