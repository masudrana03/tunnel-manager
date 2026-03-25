<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\ValetProxyCommandServiceInterface;
use Symfony\Component\Process\Process;

final class ValetProxyCommandService implements ValetProxyCommandServiceInterface
{
    private const int TIMEOUT = 120;

    /**
     * @param  array<int, string>  $args
     * @return array{output: string, exitCode: int, success: bool}
     */
    public function runComposer(array $args, string $workingDirectory): array
    {
        $command = array_merge(['valet', 'composer'], $args);

        return $this->execute($command, $workingDirectory);
    }

    /**
     * @param  array<int, string>  $args
     * @return array{output: string, exitCode: int, success: bool}
     */
    public function runPhp(array $args, string $workingDirectory): array
    {
        $command = array_merge(['valet', 'php'], $args);

        return $this->execute($command, $workingDirectory);
    }

    /**
     * @param  array<int, string>  $args
     * @return array{output: string, exitCode: int, success: bool}
     */
    public function runArtisan(array $args, string $workingDirectory): array
    {
        $command = array_merge(['valet', 'php', 'artisan'], $args);

        return $this->execute($command, $workingDirectory);
    }

    /**
     * @param  array<int, string>  $command
     * @return array{output: string, exitCode: int, success: bool}
     */
    private function execute(array $command, string $workingDirectory): array
    {
        $process = new Process($command, $workingDirectory);
        $process->setTimeout(self::TIMEOUT);
        $process->run();

        $output = $process->getOutput();

        if (! $process->isSuccessful()) {
            $output .= $process->getErrorOutput();
        }

        return [
            'output' => $output,
            'exitCode' => $process->getExitCode() ?? 1,
            'success' => $process->isSuccessful(),
        ];
    }
}
