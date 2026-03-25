<?php

declare(strict_types=1);

namespace App\Contracts;

interface ValetDatabaseServiceInterface
{
    /** @return array<int, array{name: string, size: string, tables: int}> */
    public function listDatabases(): array;

    public function createDatabase(string $name): void;

    public function dropDatabase(string $name): void;

    /** @return string The path to the exported SQL file */
    public function exportDatabase(string $name): string;

    public function importDatabase(string $filePath, ?string $databaseName = null): void;

    public function resetDatabase(string $name): void;

    public function isDatabaseConfigured(): bool;
}
