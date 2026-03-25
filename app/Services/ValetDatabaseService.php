<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\ValetDatabaseServiceInterface;
use RuntimeException;
use Symfony\Component\Process\Process;

final class ValetDatabaseService implements ValetDatabaseServiceInterface
{
    /** @return array<int, array{name: string, size: string, tables: int}> */
    public function listDatabases(): array
    {
        $process = new Process(['valet', 'db:list', '--json']);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            // Try without --json flag as fallback
            $process2 = new Process(['valet', 'db:list']);
            $process2->setTimeout(30);
            $process2->run();

            if (! $process2->isSuccessful()) {
                throw new RuntimeException($process2->getErrorOutput() ?: 'Failed to list databases');
            }

            return $this->parseDatabaseList($process2->getOutput());
        }

        /** @var array<int, array{name: string, size: string, tables: int}>|null $data */
        $data = json_decode($process->getOutput(), true);

        if (! is_array($data)) {
            return [];
        }

        return $data;
    }

    public function createDatabase(string $name): void
    {
        $process = new Process(['valet', 'db:create', $name]);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException($process->getErrorOutput() ?: "Failed to create database: {$name}");
        }
    }

    public function dropDatabase(string $name): void
    {
        $process = new Process(['valet', 'db:drop', $name]);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException($process->getErrorOutput() ?: "Failed to drop database: {$name}");
        }
    }

    public function exportDatabase(string $name): string
    {
        $outputPath = sys_get_temp_dir().'/'.$name.'_'.date('Y-m-d_H-i-s').'.sql';

        $process = new Process(['valet', 'db:export', $name, '--output='.$outputPath]);
        $process->setTimeout(120);
        $process->run();

        if (! $process->isSuccessful()) {
            // Try alternate syntax
            $process2 = new Process(['valet', 'db:export', $name]);
            $process2->setTimeout(120);
            $process2->run();

            if (! $process2->isSuccessful()) {
                throw new RuntimeException($process2->getErrorOutput() ?: "Failed to export database: {$name}");
            }

            // Write output to file
            file_put_contents($outputPath, $process2->getOutput());
        }

        return $outputPath;
    }

    public function importDatabase(string $filePath, ?string $databaseName = null): void
    {
        $command = ['valet', 'db:import', $filePath];

        if ($databaseName !== null) {
            $command[] = $databaseName;
        }

        $process = new Process($command);
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException($process->getErrorOutput() ?: 'Failed to import database');
        }
    }

    public function resetDatabase(string $name): void
    {
        $process = new Process(['valet', 'db:reset', $name]);
        $process->setTimeout(60);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException($process->getErrorOutput() ?: "Failed to reset database: {$name}");
        }
    }

    public function isDatabaseConfigured(): bool
    {
        $process = new Process(['valet', 'db:list']);
        $process->setTimeout(10);
        $process->run();

        return $process->isSuccessful();
    }

    /** @return array<int, array{name: string, size: string, tables: int}> */
    private function parseDatabaseList(string $output): array
    {
        $databases = [];
        $lines = explode("\n", trim($output));

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '+') || ! str_starts_with($line, '|')) {
                continue;
            }

            $parts = array_map('trim', explode('|', trim($line, '|')));

            if (count($parts) >= 1 && $parts[0] !== 'Database' && $parts[0] !== '') {
                $databases[] = [
                    'name' => $parts[0],
                    'size' => $parts[1] ?? 'N/A',
                    'tables' => (int) ($parts[2] ?? 0),
                ];
            }
        }

        return $databases;
    }
}
