<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;
use Symfony\Component\Process\Process;

final class ComposerService
{
    private readonly string $composerBinary;

    public function __construct()
    {
        $this->composerBinary = '/usr/local/bin/composer';
    }

    /**
     * Run composer install with streaming output via callback.
     *
     * @param  callable(string $data): void  $callback
     */
    public function install(callable $callback): void
    {
        $command = [...$this->composerCommand(), 'install'];

        $process = new Process($command);
        $process->setTimeout(600);

        $process->run(function (string $type, string $data) use ($callback): void {
            foreach (explode("\n", trim($data)) as $line) {
                if ($line !== '') {
                    $callback($line);
                }
            }
        });

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Composer install failed: '.$process->getErrorOutput());
        }
    }

    /**
     * Remove a package.
     */
    public function removePackage(string $package): void
    {
        $package = trim($package);

        if ($package === '') {
            throw new RuntimeException('Package name cannot be empty.');
        }

        $command = [...$this->composerCommand(), 'remove', $package];

        $process = new Process($command);
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to remove package '.$package.': '.$process->getErrorOutput());
        }
    }

    /**
     * Reinstall all packages (remove vendor + install).
     *
     * @param  callable(string $data): void  $callback
     */
    public function reinstall(callable $callback): void
    {
        $vendorDir = base_path('vendor');

        // Remove vendor directory if it exists
        if (is_dir($vendorDir)) {
            $process = new Process(['rm', '-rf', $vendorDir]);
            $process->run();

            if (! $process->isSuccessful()) {
                throw new RuntimeException('Failed to remove vendor directory: '.$process->getErrorOutput());
            }
        }

        // Also remove composer.lock if we want a completely fresh install
        $composerLock = base_path('composer.lock');
        if (file_exists($composerLock)) {
            unlink($composerLock);
        }

        // Run composer install
        $this->install($callback);
    }

    /**
     * Get list of installed packages.
     *
     * @return array<int, array{name: string, version: string}>
     */
    public function getInstalledPackages(): array
    {
        $command = [...$this->composerCommand(), 'show', '--format', 'json'];

        $process = new Process($command);
        $process->run();

        if (! $process->isSuccessful()) {
            return [];
        }

        $output = $process->getOutput();
        $data = json_decode($output, true);

        if ($data === null || ! isset($data['installed'])) {
            return [];
        }

        $packages = [];
        foreach ($data['installed'] as $package) {
            if (isset($package['name'], $package['version'])) {
                $packages[] = [
                    'name' => $package['name'],
                    'version' => str_replace('v', '', $package['version']),
                ];
            }
        }

        return $packages;
    }

    /**
     * Get composer version.
     */
    public function getComposerVersion(): string
    {
        $command = [...$this->composerCommand(), '--version'];

        $process = new Process($command);
        $process->run();

        if (! $process->isSuccessful()) {
            return 'Unknown';
        }

        $output = $process->getOutput();

        // Extract version from "Composer version 2.x.x"
        preg_match('/Composer version (\d+\.\d+\.\d+)/', $output, $matches);

        return $matches[1] ?? 'Unknown';
    }

    /**
     * Get the composer command array.
     *
     * @return array<int, string>
     */
    private function composerCommand(): array
    {
        return ['php8.3', $this->composerBinary];
    }
}
