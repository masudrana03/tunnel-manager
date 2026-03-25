<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PhpVersionServiceInterface;
use RuntimeException;
use Symfony\Component\Process\Process;

final class PhpVersionService implements PhpVersionServiceInterface
{
    /**
     * Get all installed PHP versions from Valet.
     *
     * @return array<int, string> e.g. ['8.2', '8.3', '8.4']
     */
    public function getInstalledVersions(): array
    {
        $process = new Process(['valet', 'installed']);
        $process->run();

        if (! $process->isSuccessful()) {
            return [];
        }

        $output = $process->getOutput();
        $versions = [];

        // Parse valet installed output to extract PHP versions
        // Format: "php@8.2", "php@8.3", etc.
        preg_match_all('/php@(\d+\.\d+)/', $output, $matches);

        // preg_match_all always sets $matches[1] to an array (possibly empty)
        $versions = count($matches[1]) > 0
            ? array_values(array_unique($matches[1]))
            : [];

        return $versions;
    }

    /**
     * Get the current CLI PHP version.
     */
    public function getCliVersion(): string
    {
        $process = new Process(['php8.3', '--version']);
        $process->run();

        if (! $process->isSuccessful()) {
            return 'Unknown';
        }

        $output = $process->getOutput();

        // Extract version from "PHP 8.3.x (cli)..."
        preg_match('/PHP (\d+\.\d+)/', $output, $matches);

        return $matches[1] ?? 'Unknown';
    }

    /**
     * Get the current web/FPM PHP version (Valet's PHP).
     */
    public function getWebVersion(): string
    {
        $process = new Process(['valet', 'which', 'php']);
        $process->run();

        if (! $process->isSuccessful()) {
            return 'Unknown';
        }

        $binaryPath = trim($process->getOutput());

        // Extract version from path like "/home/user/.config/valet/bin/php@8.3"
        preg_match('/php@(\d+\.\d+)$/', $binaryPath, $matches);

        if (isset($matches[1])) {
            return $matches[1];
        }

        // Fallback: try to get version from the binary directly
        $versionProcess = new Process([$binaryPath, '--version']);
        $versionProcess->run();

        if ($versionProcess->isSuccessful()) {
            $output = $versionProcess->getOutput();
            preg_match('/PHP (\d+\.\d+)/', $output, $versionMatches);

            return $versionMatches[1] ?? 'Unknown';
        }

        return 'Unknown';
    }

    /**
     * Switch PHP version using Valet.
     */
    public function switchVersion(string $version): void
    {
        $version = trim($version);

        if ($version === '') {
            throw new RuntimeException('PHP version cannot be empty.');
        }

        // Validate version format (e.g., "8.3")
        if (! preg_match('/^\d+\.\d+$/', $version)) {
            throw new RuntimeException('Invalid PHP version format. Expected format: X.Y (e.g., 8.3)');
        }

        $process = new Process(['valet', 'use', 'php@'.$version]);
        $process->setTimeout(60);
        $process->run();

        if (! $process->isSuccessful()) {
            $error = $process->getErrorOutput();

            throw new RuntimeException('Failed to switch PHP version: '.$error);
        }
    }

    /**
     * Get Composer version.
     */
    public function getComposerVersion(): string
    {
        $process = new Process(['php8.3', '/usr/local/bin/composer', '--version']);
        $process->run();

        if (! $process->isSuccessful()) {
            return 'Unknown';
        }

        $output = $process->getOutput();

        // Extract version from "Composer version 2.x.x"
        preg_match('/Composer version (\d+\.\d+\.\d+)/', $output, $matches);

        return $matches[1] ?? 'Unknown';
    }
}
