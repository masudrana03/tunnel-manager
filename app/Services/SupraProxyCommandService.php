<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\SupraProxyCommandServiceInterface;
use App\Services\Native\CommandService;

final class SupraProxyCommandService implements SupraProxyCommandServiceInterface
{
    public function __construct(
        private readonly CommandService $command,
    ) {}

    public function runComposer(array $args, string $workingDirectory): array
    {
        $result = $this->command->composer(implode(' ', $args), $workingDirectory);

        return [
            'output' => $result->output,
            'exitCode' => $result->exitCode,
            'success' => $result->isSuccessful(),
        ];
    }

    public function runPhp(array $args, string $workingDirectory): array
    {
        $result = $this->command->php(implode(' ', $args), $workingDirectory);

        return [
            'output' => $result->output,
            'exitCode' => $result->exitCode,
            'success' => $result->isSuccessful(),
        ];
    }

    public function runArtisan(array $args, string $workingDirectory): array
    {
        $result = $this->command->artisan(implode(' ', $args), $workingDirectory);

        return [
            'output' => $result->output,
            'exitCode' => $result->exitCode,
            'success' => $result->isSuccessful(),
        ];
    }
}
