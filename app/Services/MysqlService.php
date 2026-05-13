<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\MysqlServiceInterface;
use App\Models\AppSetting;
use App\Models\MysqlConnection;
use App\Support\Platform;
use Exception;
use Illuminate\Support\Facades\Crypt;
use RuntimeException;
use Symfony\Component\Process\Process;

class MysqlService implements MysqlServiceInterface
{
    public function isInstalled(): bool
    {
        $process = new Process(['which', 'mysql']);
        $process->run();

        return $process->isSuccessful() && trim($process->getOutput()) !== '';
    }

    public function getVersion(): string
    {
        $process = new Process(['mysql', '--version']);
        $process->setTimeout(10);
        $process->run();

        if (! $process->isSuccessful()) {
            return 'Unknown';
        }

        $output = trim($process->getOutput());
        if (preg_match('/(\d+\.\d+\.\d+)/', $output, $matches)) {
            return $matches[1];
        }

        return 'Unknown';
    }

    public function getServiceStatus(): string
    {
        $conn = MysqlConnection::getDefault();

        if ($conn === null) {
            return $this->detectServiceStatus();
        }

        $args = $this->buildMysqladminArgs($conn->host, $conn->port, $conn->username, $conn->password);
        $args[] = 'ping';

        $process = new Process($args);
        $process->setTimeout(5);
        $process->run();

        if ($process->isSuccessful()) {
            return 'running';
        }

        return $this->detectServiceStatus();
    }

    public function startService(): void
    {
        $this->runServiceCommand(
            Platform::isMacos()
                ? ['brew', 'services', 'start', 'mysql']
                : ['systemctl', 'start', 'mysql'],
        );
    }

    public function stopService(): void
    {
        $this->runServiceCommand(
            Platform::isMacos()
                ? ['brew', 'services', 'stop', 'mysql']
                : ['systemctl', 'stop', 'mysql'],
        );
    }

    public function restartService(): void
    {
        $this->runServiceCommand(
            Platform::isMacos()
                ? ['brew', 'services', 'restart', 'mysql']
                : ['systemctl', 'restart', 'mysql'],
        );
    }

    public function testConnection(string $host, int $port, string $user, string $password): bool
    {
        $args = $this->buildMysqladminArgs($host, $port, $user, $password);
        $args[] = 'ping';

        $process = new Process($args);
        $process->setTimeout(5);
        $process->run();

        return $process->isSuccessful();
    }

    /**
     * @return array<int, array{name: string, size: string, tables: int}>
     */
    public function listDatabases(): array
    {
        $conn = $this->requireConnection();
        $args = $this->buildMysqlArgs($conn->host, $conn->port, $conn->username, $conn->password);
        $args = array_merge($args, [
            '--batch',
            '--skip-column-names',
            '-e',
            'SELECT s.schema_name, ROUND(SUM(t.data_length + t.index_length) / 1024 / 1024, 2) as size, COUNT(t.table_name) as tables FROM information_schema.schemata s LEFT JOIN information_schema.tables t ON s.schema_name = t.table_schema WHERE s.schema_name NOT IN ("information_schema", "mysql", "performance_schema", "sys") GROUP BY s.schema_name ORDER BY s.schema_name',
        ]);

        $process = new Process($args);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to list databases: '.($process->getErrorOutput() ?: 'Unknown error'));
        }

        $databases = [];
        $lines = array_filter(explode("\n", trim($process->getOutput())));

        foreach ($lines as $line) {
            $parts = explode("\t", $line);
            if (count($parts) >= 1 && $parts[0] !== '') {
                $databases[] = [
                    'name' => $parts[0],
                    'size' => isset($parts[1]) && $parts[1] !== 'NULL' ? $parts[1].' MB' : '0.00 MB',
                    'tables' => isset($parts[2]) && $parts[2] !== 'NULL' ? (int) $parts[2] : 0,
                ];
            }
        }

        return $databases;
    }

    public function createDatabase(string $name, string $charset = 'utf8mb4', string $collation = 'utf8mb4_unicode_ci'): void
    {
        $conn = $this->requireConnection();
        $sql = "CREATE DATABASE `{$name}` CHARACTER SET {$charset} COLLATE {$collation}";

        $args = $this->buildMysqlArgs($conn->host, $conn->port, $conn->username, $conn->password);
        $args = array_merge($args, ['-e', $sql]);

        $process = new Process($args);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to create database: '.($process->getErrorOutput() ?: 'Unknown error'));
        }
    }

    public function dropDatabase(string $name): void
    {
        $conn = $this->requireConnection();
        $args = $this->buildMysqlArgs($conn->host, $conn->port, $conn->username, $conn->password);
        $args = array_merge($args, ['-e', "DROP DATABASE `{$name}`"]);

        $process = new Process($args);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to drop database: '.($process->getErrorOutput() ?: 'Unknown error'));
        }
    }

    /**
     * @return array<int, array{name: string, rows: int|null, size: string, engine: string, comment: string}>
     */
    public function listTables(string $database): array
    {
        $conn = $this->requireConnection();
        $safeDb = preg_replace('/[^a-zA-Z0-9_\-]/', '', $database);
        $sql = "SELECT table_name, engine, table_rows, CONCAT(ROUND((data_length + index_length) / 1024 / 1024, 2), ' MB') as size, table_comment FROM information_schema.tables WHERE table_schema = '".addslashes($safeDb)."' ORDER BY table_name";

        $args = $this->buildMysqlArgs($conn->host, $conn->port, $conn->username, $conn->password);
        $args = array_merge($args, ['--batch', '--skip-column-names', '-e', $sql]);

        $process = new Process($args);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to list tables: '.($process->getErrorOutput() ?: 'Unknown error'));
        }

        $tables = [];
        $lines = array_filter(explode("\n", trim($process->getOutput())));

        foreach ($lines as $line) {
            $parts = explode("\t", $line);
            if (count($parts) >= 1 && $parts[0] !== '') {
                $rowsRaw = $parts[2] ?? null;
                $tables[] = [
                    'name' => $parts[0],
                    'engine' => $parts[1] ?? '',
                    'rows' => ($rowsRaw !== null && $rowsRaw !== 'NULL') ? (int) $rowsRaw : null,
                    'size' => $parts[3] ?? '0 MB',
                    'comment' => $parts[4] ?? '',
                ];
            }
        }

        return $tables;
    }

    /**
     * @return array<int, array{user: string, host: string}>
     */
    public function listUsers(): array
    {
        $conn = $this->requireConnection();
        $args = $this->buildMysqlArgs($conn->host, $conn->port, $conn->username, $conn->password);
        $args = array_merge($args, ['--batch', '--skip-column-names', '-e', 'SELECT user, host FROM mysql.user ORDER BY user, host']);

        $process = new Process($args);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to list users: '.($process->getErrorOutput() ?: 'Unknown error'));
        }

        $users = [];
        $lines = array_filter(explode("\n", trim($process->getOutput())));

        foreach ($lines as $line) {
            $parts = explode("\t", $line);
            if (count($parts) >= 2) {
                $users[] = [
                    'user' => $parts[0],
                    'host' => $parts[1],
                ];
            }
        }

        return $users;
    }

    public function createUser(string $username, string $host, string $password): void
    {
        $conn = $this->requireConnection();
        $safeUser = preg_replace('/[^a-zA-Z0-9_\-]/', '', $username);
        $safeHost = preg_replace('/[^a-zA-Z0-9_.\-%]/', '', $host);
        $escapedPassword = addslashes($password);
        $sql = "CREATE USER '{$safeUser}'@'{$safeHost}' IDENTIFIED BY '{$escapedPassword}'; FLUSH PRIVILEGES";

        $args = $this->buildMysqlArgs($conn->host, $conn->port, $conn->username, $conn->password);
        $args = array_merge($args, ['-e', $sql]);

        $process = new Process($args);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to create user: '.($process->getErrorOutput() ?: 'Unknown error'));
        }
    }

    public function dropUser(string $username, string $host): void
    {
        $conn = $this->requireConnection();
        $sql = "DROP USER '{$username}'@'{$host}'; FLUSH PRIVILEGES";

        $args = $this->buildMysqlArgs($conn->host, $conn->port, $conn->username, $conn->password);
        $args = array_merge($args, ['-e', $sql]);

        $process = new Process($args);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to drop user: '.($process->getErrorOutput() ?: 'Unknown error'));
        }
    }

    /**
     * @return array<int, string>
     */
    public function showGrants(string $username, string $host): array
    {
        $conn = $this->requireConnection();
        $args = $this->buildMysqlArgs($conn->host, $conn->port, $conn->username, $conn->password);
        $safeUser = preg_replace('/[^a-zA-Z0-9_\-]/', '', $username);
        $safeHost = preg_replace('/[^a-zA-Z0-9_.\-%]/', '', $host);
        $args = array_merge($args, ['--batch', '--skip-column-names', '-e', "SHOW GRANTS FOR '{$safeUser}'@'{$safeHost}'"]);

        $process = new Process($args);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            return [];
        }

        return array_values(array_filter(explode("\n", trim($process->getOutput()))));
    }

    public function grantPrivileges(string $privileges, string $database, string $table, string $username, string $host): void
    {
        $conn = $this->requireConnection();
        $allowed = ['SELECT', 'INSERT', 'UPDATE', 'DELETE', 'CREATE', 'DROP', 'INDEX', 'ALTER', 'REFERENCES', 'CREATE VIEW', 'SHOW VIEW', 'TRIGGER', 'EXECUTE', 'ALTER ROUTINE', 'CREATE ROUTINE', 'ALL PRIVILEGES'];
        $privList = array_map('trim', explode(',', mb_strtoupper($privileges)));
        foreach ($privList as $p) {
            if (! in_array($p, $allowed)) {
                throw new RuntimeException("Invalid privilege: {$p}");
            }
        }
        $safeDb = preg_replace('/[^a-zA-Z0-9_\-]/', '', $database);
        $safeTable = preg_replace('/[^a-zA-Z0-9_*]/', '', $table);
        $safeUser = preg_replace('/[^a-zA-Z0-9_\-]/', '', $username);
        $safeHost = preg_replace('/[^a-zA-Z0-9_.\-%]/', '', $host);
        $safePrivs = implode(', ', $privList);
        $sql = "GRANT {$safePrivs} ON `{$safeDb}`.`{$safeTable}` TO '{$safeUser}'@'{$safeHost}'; FLUSH PRIVILEGES";

        $args = $this->buildMysqlArgs($conn->host, $conn->port, $conn->username, $conn->password);
        $args = array_merge($args, ['-e', $sql]);

        $process = new Process($args);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to grant privileges: '.($process->getErrorOutput() ?: 'Unknown error'));
        }
    }

    public function revokePrivileges(string $privileges, string $database, string $table, string $username, string $host): void
    {
        $conn = $this->requireConnection();
        $sql = "REVOKE {$privileges} ON `{$database}`.`{$table}` FROM '{$username}'@'{$host}'; FLUSH PRIVILEGES";

        $args = $this->buildMysqlArgs($conn->host, $conn->port, $conn->username, $conn->password);
        $args = array_merge($args, ['-e', $sql]);

        $process = new Process($args);
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to revoke privileges: '.($process->getErrorOutput() ?: 'Unknown error'));
        }
    }

    public function flushPrivileges(): void
    {
        $conn = $this->requireConnection();
        $args = $this->buildMysqlArgs($conn->host, $conn->port, $conn->username, $conn->password);
        $args = array_merge($args, ['-e', 'FLUSH PRIVILEGES']);

        $process = new Process($args);
        $process->setTimeout(10);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to flush privileges: '.($process->getErrorOutput() ?: 'Unknown error'));
        }
    }

    /**
     * @return array{columns: array<int, string>, rows: array<int, array<string, string|null>>, affected: int, time: float}
     */
    public function runQuery(string $database, string $sql): array
    {
        $conn = $this->requireConnection();
        $args = $this->buildMysqlArgs($conn->host, $conn->port, $conn->username, $conn->password);
        $args = array_merge($args, ['--batch', $database, '-e', $sql]);

        $process = new Process($args);
        $process->setTimeout(30);

        $start = microtime(true);
        $process->run();
        $time = round(microtime(true) - $start, 4);

        if (! $process->isSuccessful()) {
            throw new RuntimeException($process->getErrorOutput() ?: 'Query failed');
        }

        $output = trim($process->getOutput());

        if ($output === '') {
            return ['columns' => [], 'rows' => [], 'affected' => 0, 'time' => $time];
        }

        $lines = explode("\n", $output);
        $headers = explode("\t", array_shift($lines));
        $rows = [];

        foreach ($lines as $line) {
            if ($line === '') {
                continue;
            }

            $values = explode("\t", $line);
            $row = [];

            foreach ($headers as $i => $col) {
                $val = $values[$i] ?? null;
                $row[$col] = ($val === 'NULL') ? null : $val;
            }

            $rows[] = $row;
        }

        return [
            'columns' => $headers,
            'rows' => $rows,
            'affected' => count($rows),
            'time' => $time,
        ];
    }

    public function exportDatabase(string $name): string
    {
        $conn = $this->requireConnection();
        $tmpFile = sys_get_temp_dir().DIRECTORY_SEPARATOR.$name.'_'.time().'.sql';

        $args = $this->buildMysqldumpArgs($conn->host, $conn->port, $conn->username, $conn->password);
        $args[] = $name;

        $process = new Process($args);
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to export database: '.($process->getErrorOutput() ?: 'Unknown error'));
        }

        file_put_contents($tmpFile, $process->getOutput());

        return $tmpFile;
    }

    public function importDatabase(string $filePath, ?string $name = null): void
    {
        $conn = $this->requireConnection();
        $escapedPassword = escapeshellarg($conn->password);
        $escapedFile = escapeshellarg($filePath);
        $escapedName = escapeshellarg($name ?? '');

        $cmd = sprintf(
            'mysql -u%s -p%s -h%s -P%d %s < %s',
            escapeshellarg($conn->username),
            $escapedPassword,
            escapeshellarg($conn->host),
            $conn->port,
            $escapedName,
            $escapedFile,
        );

        $process = Process::fromShellCommandline($cmd);
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Failed to import database: '.($process->getErrorOutput() ?: 'Unknown error'));
        }
    }

    /**
     * Reset (drop + recreate) a database.
     */
    public function resetDatabase(string $name): void
    {
        $conn = $this->requireConnection();

        $this->dropDatabase($name);
        $this->createDatabase($name);
    }

    /**
     * Check if a database connection is configured and working.
     */
    public function isDatabaseConfigured(): bool
    {
        $conn = MysqlConnection::getDefault();

        if ($conn === null) {
            return false;
        }

        try {
            return $this->testConnection(
                $conn->host,
                $conn->port,
                $conn->username,
                $conn->password,
            );
        } catch (RuntimeException) {
            return false;
        }
    }

    private function detectServiceStatus(): string
    {
        if (Platform::isMacos()) {
            $process = new Process(['brew', 'services', 'list']);
            $process->setTimeout(10);
            $process->run();

            if ($process->isSuccessful()) {
                $output = $process->getOutput();
                if (preg_match('/mysql\s+started/', $output)) {
                    return 'running';
                }

                if (preg_match('/mysql\s+stopped/', $output)) {
                    return 'stopped';
                }
            }

            return 'unknown';
        }

        $process = new Process(['systemctl', 'is-active', 'mysql']);
        $process->setTimeout(10);
        $process->run();

        $status = trim($process->getOutput());

        if ($status === 'active') {
            return 'running';
        }

        if ($status === 'inactive') {
            return 'stopped';
        }

        // Try mysqld as well
        $process2 = new Process(['systemctl', 'is-active', 'mysqld']);
        $process2->setTimeout(10);
        $process2->run();

        $status2 = trim($process2->getOutput());

        if ($status2 === 'active') {
            return 'running';
        }

        if ($status2 === 'inactive') {
            return 'stopped';
        }

        return 'unknown';
    }

    private function requireConnection(): MysqlConnection
    {
        $conn = MysqlConnection::getDefault();

        if ($conn === null) {
            throw new RuntimeException('No MySQL connection configured. Please set up connection settings first.');
        }

        return $conn;
    }

    /**
     * @return array<int, string>
     */
    private function buildMysqlArgs(string $host, int $port, string $username, string $password): array
    {
        $args = ['mysql', "-u{$username}", "-h{$host}", "-P{$port}"];

        if ($password !== '') {
            $args[] = "-p{$password}";
        }

        return $args;
    }

    /**
     * @return array<int, string>
     */
    private function buildMysqladminArgs(string $host, int $port, string $username, string $password): array
    {
        $args = ['mysqladmin', "-u{$username}", "-h{$host}", "-P{$port}"];

        if ($password !== '') {
            $args[] = "-p{$password}";
        }

        return $args;
    }

    /**
     * @return array<int, string>
     */
    private function buildMysqldumpArgs(string $host, int $port, string $username, string $password): array
    {
        $args = ['mysqldump', "-u{$username}", "-h{$host}", "-P{$port}"];

        if ($password !== '') {
            $args[] = "-p{$password}";
        }

        return $args;
    }

    /**
     * Run a service control command.
     * On Linux, systemctl requires elevated privileges — uses sudo -S with the stored password.
     * On macOS, brew services runs without sudo.
     *
     * @param  array<int, string>  $command
     */
    private function runServiceCommand(array $command): void
    {
        if (Platform::isMacos()) {
            $process = new Process($command);
            $process->setTimeout(30);
            $process->run();

            if (! $process->isSuccessful()) {
                throw new RuntimeException(
                    $process->getErrorOutput() ?: $process->getOutput()
                );
            }

            return;
        }

        $sudoPassword = $this->getSudoPassword();

        if ($sudoPassword === null) {
            throw new RuntimeException(
                'Requires sudo. Save your system password in Settings → System.'
            );
        }

        $process = new Process(array_merge(['sudo', '-S'], $command));
        $process->setInput($sudoPassword."\n");
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException(
                'Command failed with sudo. Check your password in Settings → System.'
            );
        }
    }

    /**
     * Retrieve the stored sudo password (decrypted), or null if not set.
     */
    private function getSudoPassword(): ?string
    {
        $encrypted = AppSetting::getValue('sudo_password');

        if ($encrypted === null) {
            return null;
        }

        try {
            /** @var string */
            return Crypt::decrypt($encrypted);
        } catch (Exception) {
            return null;
        }
    }
}
