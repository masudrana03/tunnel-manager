<?php

declare(strict_types=1);

namespace App\Contracts;

interface MysqlServiceInterface
{
    // Service control
    public function isInstalled(): bool;

    public function getVersion(): string;

    /**
     * Returns 'running', 'stopped', or 'unknown'.
     */
    public function getServiceStatus(): string;

    public function startService(): void;

    public function stopService(): void;

    public function restartService(): void;

    // Connection test
    public function testConnection(string $host, int $port, string $user, string $password): bool;

    // Databases
    /** @return array<int, array{name: string, size: string, tables: int}> */
    public function listDatabases(): array;

    public function createDatabase(string $name, string $charset = 'utf8mb4', string $collation = 'utf8mb4_unicode_ci'): void;

    public function dropDatabase(string $name): void;

    // Tables
    /** @return array<int, array{name: string, rows: int|null, size: string, engine: string, comment: string}> */
    public function listTables(string $database): array;

    // Users
    /** @return array<int, array{user: string, host: string}> */
    public function listUsers(): array;

    public function createUser(string $username, string $host, string $password): void;

    public function dropUser(string $username, string $host): void;

    // Permissions
    /** @return array<int, string> */
    public function showGrants(string $username, string $host): array;

    public function grantPrivileges(string $privileges, string $database, string $table, string $username, string $host): void;

    public function revokePrivileges(string $privileges, string $database, string $table, string $username, string $host): void;

    public function flushPrivileges(): void;

    // Query runner
    /** @return array{columns: array<int, string>, rows: array<int, array<string, string|null>>, affected: int, time: float} */
    public function runQuery(string $database, string $sql): array;

    // Export / import
    /**
     * Returns temp file path.
     */
    public function exportDatabase(string $name): string;

    public function importDatabase(string $filePath, ?string $name = null): void;

    // Reset & Configuration
    public function resetDatabase(string $name): void;

    public function isDatabaseConfigured(): bool;
}
