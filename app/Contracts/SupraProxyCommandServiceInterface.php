<?php

declare(strict_types=1);

namespace App\Contracts;

interface SupraProxyCommandServiceInterface
{
    /**
     * @param  array<int, string>  $args
     * @return array{output: string, exitCode: int, success: bool}
     */
    public function runComposer(array $args, string $workingDirectory): array;

    /**
     * @param  array<int, string>  $args
     * @return array{output: string, exitCode: int, success: bool}
     */
    public function runPhp(array $args, string $workingDirectory): array;

    /**
     * @param  array<int, string>  $args
     * @return array{output: string, exitCode: int, success: bool}
     */
    public function runArtisan(array $args, string $workingDirectory): array;
}
