<?php

declare(strict_types=1);

namespace App\Services\Native;

use RuntimeException;
use Symfony\Component\Process\Process;

class ProcessResult
{
    public function __construct(
        public readonly string $output,
        public readonly string $errorOutput,
        public readonly int $exitCode,
    ) {}

    public function isSuccessful(): bool
    {
        return $this->exitCode === 0;
    }
}

class CommandService
{
    public function __construct(
        private readonly Process $process,
    ) {}

    public function composer(string $args, string $cwd): ProcessResult
    {
        if (! $this->isAbsoluteOrRelativePath($cwd)) {
            throw new RuntimeException("Invalid working directory: {$cwd}");
        }

        $command = ['composer', ...explode(' ', trim($args))];

        return $this->runCommand($command, $cwd);
    }

    public function php(string $args, string $cwd): ProcessResult
    {
        if (! $this->isAbsoluteOrRelativePath($cwd)) {
            throw new RuntimeException("Invalid working directory: {$cwd}");
        }

        $command = ['php', ...explode(' ', trim($args))];

        return $this->runCommand($command, $cwd);
    }

    public function artisan(string $args, string $cwd): ProcessResult
    {
        if (! $this->isAbsoluteOrRelativePath($cwd)) {
            throw new RuntimeException("Invalid working directory: {$cwd}");
        }

        $command = ['php', 'artisan', ...explode(' ', trim($args))];

        return $this->runCommand($command, $cwd);
    }

    private function runCommand(array $command, string $cwd): ProcessResult
    {
        $process = new Process($command, $cwd);
        $process->setTimeout(600);
        $process->run();

        return new ProcessResult(
            $process->getOutput(),
            $process->getErrorOutput(),
            $process->getExitCode() ?? -1,
        );
    }

    private function isAbsoluteOrRelativePath(string $path): bool
    {
        if (str_starts_with($path, '/') || str_starts_with($path, '~')) {
            return true;
        }

        if (str_starts_with($path, './') || str_starts_with($path, '../')) {
            return true;
        }

        return $this->isAlphaNumericPath($path);
    }

    private function isAlphaNumericPath(string $path): bool
    {
        return (bool) preg_match('/^[a-zA-Z0-9._\-\/]+$/', $path);
    }
}
