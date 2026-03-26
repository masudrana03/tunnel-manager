# Project: MySQL Manager Feature
**Created:** 2026-03-26
**Progress:** 0% (0/20 milestones complete)
**Last Updated:** 2026-03-26 00:00

## Overview
Implement a full MySQL Manager section in TunnelManager, accessible at `/mysql`, following the exact same architecture as the Valet section. The feature wraps the `mysql` CLI (and `mysqladmin`, `mysqldump`) via Symfony Process to manage a locally installed MySQL instance — no external library dependency needed.

Key capabilities: service status + start/stop, connection settings stored in app SQLite, database CRUD, table browser, user + permissions management, import/export (SQL dump), and a raw SQL query runner.

---

## Architecture Summary

```
Backend
  app/Contracts/MysqlServiceInterface.php
  app/Services/MysqlService.php
  app/Http/Controllers/MysqlController.php          — overview / status
  app/Http/Controllers/MysqlDatabaseController.php  — DB CRUD + tables
  app/Http/Controllers/MysqlUserController.php       — users + grants
  app/Http/Controllers/MysqlQueryController.php      — raw SQL runner
  app/Http/Controllers/MysqlExportController.php     — dump + import
  app/Http/Requests/Mysql/...                        — form requests
  database/migrations/..._create_mysql_connections_table.php

Frontend (resources/js/)
  layouts/mysql-layout.jsx
  components/mysql/mysql-nav.jsx
  pages/mysql/overview.jsx
  pages/mysql/databases.jsx
  pages/mysql/tables.jsx
  pages/mysql/users.jsx
  pages/mysql/import-export.jsx
  pages/mysql/query.jsx
  pages/mysql/settings.jsx
```

---

## App-Level Storage (SQLite migration)

A single `mysql_connections` table stores the active connection profile. Only one row is ever active at a time (the "default" profile).

```sql
CREATE TABLE mysql_connections (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    host        VARCHAR(255) NOT NULL DEFAULT '127.0.0.1',
    port        SMALLINT UNSIGNED NOT NULL DEFAULT 3306,
    username    VARCHAR(64) NOT NULL DEFAULT 'root',
    password    VARCHAR(255) NOT NULL DEFAULT '',
    created_at  DATETIME,
    updated_at  DATETIME
);
```

No Eloquent model needed beyond a thin `MysqlConnection` model (no relationships).

---

## MysqlServiceInterface — Key Method Signatures

```php
interface MysqlServiceInterface
{
    // Service control
    public function isInstalled(): bool;
    public function getVersion(): string;
    public function getServiceStatus(): string;         // 'running' | 'stopped' | 'unknown'
    public function startService(): void;
    public function stopService(): void;
    public function restartService(): void;

    // Connection test
    public function testConnection(string $host, int $port, string $user, string $password): bool;

    // Databases
    /** @return array<int, array{name: string, charset: string, collation: string}> */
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
    public function grantPrivileges(string $privileges, string $database, string $username, string $host): void;
    public function revokePrivileges(string $privileges, string $database, string $username, string $host): void;
    public function flushPrivileges(): void;

    // Query runner
    /** @return array{columns: array<int, string>, rows: array<int, array<string, string|null>>, affected: int, time: float} */
    public function runQuery(string $database, string $sql): array;

    // Export / import
    public function exportDatabase(string $name): string;           // returns temp file path
    public function importDatabase(string $filePath, string $name): void;
}
```

---

## Route Definitions

All routes live under `prefix('mysql')->name('mysql.')` inside the existing `auth` middleware group.

```php
Route::prefix('mysql')->name('mysql.')->group(function () {

    // Overview / status
    Route::get('/',                [MysqlController::class, 'index'])         ->name('index');
    Route::post('/service/start',  [MysqlController::class, 'startService'])  ->name('service.start');
    Route::post('/service/stop',   [MysqlController::class, 'stopService'])   ->name('service.stop');
    Route::post('/service/restart',[MysqlController::class, 'restartService'])->name('service.restart');

    // Connection settings
    Route::get('/settings',        [MysqlController::class, 'settings'])      ->name('settings');
    Route::put('/settings',        [MysqlController::class, 'updateSettings'])->name('settings.update');
    Route::post('/settings/test',  [MysqlController::class, 'testConnection'])->name('settings.test');

    // Databases
    Route::get('/databases',                    [MysqlDatabaseController::class, 'index'])  ->name('databases.index');
    Route::post('/databases',                   [MysqlDatabaseController::class, 'store'])  ->name('databases.store');
    Route::delete('/databases/{name}',          [MysqlDatabaseController::class, 'destroy'])->name('databases.destroy');

    // Tables (within a database)
    Route::get('/databases/{database}/tables',  [MysqlDatabaseController::class, 'tables']) ->name('databases.tables');

    // Users
    Route::get('/users',                         [MysqlUserController::class, 'index'])     ->name('users.index');
    Route::post('/users',                        [MysqlUserController::class, 'store'])     ->name('users.store');
    Route::delete('/users/{username}/{host}',    [MysqlUserController::class, 'destroy'])   ->name('users.destroy');
    Route::get('/users/{username}/{host}/grants',[MysqlUserController::class, 'grants'])    ->name('users.grants');
    Route::post('/users/{username}/{host}/grant',[MysqlUserController::class, 'grant'])     ->name('users.grant');
    Route::post('/users/{username}/{host}/revoke',[MysqlUserController::class,'revoke'])    ->name('users.revoke');

    // Query runner
    Route::get('/query',   [MysqlQueryController::class, 'index']) ->name('query.index');
    Route::post('/query',  [MysqlQueryController::class, 'run'])   ->name('query.run');

    // Import / Export
    Route::get('/import-export',                [MysqlExportController::class, 'index'])   ->name('importexport.index');
    Route::get('/export/{name}',                [MysqlExportController::class, 'export'])  ->name('export');
    Route::post('/import',                      [MysqlExportController::class, 'import'])  ->name('import');
});
```

---

## AppController Changes

In `buildAppRegistry()`, update the `mysql` entry:

```php
[
    'key'         => 'mysql',
    'name'        => 'MySQL Manager',
    'initials'    => 'MY',
    'color'       => 'blue',
    'category'    => 'Database',
    'description' => 'Create and manage local MySQL databases.',
    'installed'   => $this->mysqlService->isInstalled(),
    'url'         => '/mysql',           // ← was null
    'installUrl'  => null,
],
```

Inject `MysqlServiceInterface` into `AppController` constructor alongside existing services.

---

## Milestone 1: Migration, Model, Service Contract
- **Status:** Pending
- **Estimated Time:** 1 hour
- **Actual Time:** _
- **Description:** Create the `mysql_connections` SQLite migration and `MysqlConnection` Eloquent model. Define `MysqlServiceInterface` in `app/Contracts/`. Bind the interface in a service provider or `AppServiceProvider`.
- **Dependencies:** None
- **Deliverables:**
  - `database/migrations/XXXX_create_mysql_connections_table.php`
  - `app/Models/MysqlConnection.php`
  - `app/Contracts/MysqlServiceInterface.php`
  - Binding registered in `AppServiceProvider`

---

## Milestone 2: MysqlService — Service Control & Connection
- **Status:** Pending
- **Estimated Time:** 2 hours
- **Actual Time:** _
- **Description:** Implement `MysqlService` covering `isInstalled()`, `getVersion()`, `getServiceStatus()`, `startService()`, `stopService()`, `restartService()`, and `testConnection()`. Use Symfony Process to shell out to `mysql --version`, `mysqladmin status`, `brew services start mysql`, `brew services stop mysql`, etc. Handle macOS (Homebrew) and Linux (systemctl) gracefully.
- **Dependencies:** Milestone 1
- **Deliverables:**
  - `app/Services/MysqlService.php` (partial — service control + connection methods)

---

## Milestone 3: MysqlService — Databases & Tables
- **Status:** Pending
- **Estimated Time:** 2 hours
- **Actual Time:** _
- **Description:** Add `listDatabases()`, `createDatabase()`, `dropDatabase()`, and `listTables()` to `MysqlService`. Use `mysql -e "SHOW DATABASES"` and `SHOW TABLE STATUS FROM \`db\`` piped through the stored connection credentials. Parse tabular output into typed arrays.
- **Dependencies:** Milestone 2
- **Deliverables:**
  - `app/Services/MysqlService.php` (database + table methods added)

---

## Milestone 4: MysqlService — Users, Grants & Query Runner
- **Status:** Pending
- **Estimated Time:** 2.5 hours
- **Actual Time:** _
- **Description:** Add `listUsers()`, `createUser()`, `dropUser()`, `showGrants()`, `grantPrivileges()`, `revokePrivileges()`, `flushPrivileges()`, and `runQuery()`. The query runner must capture columns, rows, affected row count, and execution time. Enforce a hard timeout (30s) and block destructive DDL in read-only context if needed.
- **Dependencies:** Milestone 3
- **Deliverables:**
  - `app/Services/MysqlService.php` (users + query runner methods added)

---

## Milestone 5: MysqlService — Import & Export
- **Status:** Pending
- **Estimated Time:** 1.5 hours
- **Actual Time:** _
- **Description:** Add `exportDatabase()` using `mysqldump` (writes to a temp file, returns path) and `importDatabase()` using `mysql < file`. Both respect the stored connection credentials. Timeout set to 300s for large dumps.
- **Dependencies:** Milestone 4
- **Deliverables:**
  - `app/Services/MysqlService.php` (export + import methods added, service fully implemented)

---

## Milestone 6: Form Requests
- **Status:** Pending
- **Estimated Time:** 1 hour
- **Actual Time:** _
- **Description:** Create all Form Request classes under `app/Http/Requests/Mysql/`.
- **Dependencies:** Milestone 1
- **Deliverables:**
  - `StoreMysqlConnectionRequest.php` — host, port (1–65535), username, password
  - `CreateMysqlDatabaseRequest.php` — name (regex `^[a-zA-Z0-9_-]+$`, max 64), charset, collation
  - `CreateMysqlUserRequest.php` — username (max 32), host (max 60), password (min 8)
  - `MysqlGrantRequest.php` — privileges (array), database, table (`*` allowed)
  - `MysqlQueryRequest.php` — database (nullable), sql (required string, max 65535)
  - `MysqlImportRequest.php` — file (required, mimes: sql, txt), database (required string, max 64)

---

## Milestone 7: MysqlController — Overview & Settings
- **Status:** Pending
- **Estimated Time:** 1.5 hours
- **Actual Time:** _
- **Description:** Implement `MysqlController` with `index()` (renders `mysql/overview` with service status, version, installed flag, current connection settings), `settings()`, `updateSettings()`, `testConnection()`, `startService()`, `stopService()`, `restartService()`.
- **Dependencies:** Milestones 2, 6
- **Deliverables:**
  - `app/Http/Controllers/MysqlController.php`

---

## Milestone 8: MysqlDatabaseController
- **Status:** Pending
- **Estimated Time:** 1 hour
- **Actual Time:** _
- **Description:** Implement `MysqlDatabaseController` with `index()` (renders `mysql/databases`), `store()` (create database), `destroy()` (drop database), and `tables()` (renders `mysql/tables` with table list for a given database).
- **Dependencies:** Milestones 3, 6
- **Deliverables:**
  - `app/Http/Controllers/MysqlDatabaseController.php`

---

## Milestone 9: MysqlUserController
- **Status:** Pending
- **Estimated Time:** 1 hour
- **Actual Time:** _
- **Description:** Implement `MysqlUserController` with `index()`, `store()`, `destroy()`, `grants()`, `grant()`, `revoke()`. Pass database list as a prop to the grants view so the UI can show a dropdown.
- **Dependencies:** Milestones 4, 6
- **Deliverables:**
  - `app/Http/Controllers/MysqlUserController.php`

---

## Milestone 10: MysqlQueryController & MysqlExportController
- **Status:** Pending
- **Estimated Time:** 1 hour
- **Actual Time:** _
- **Description:** Implement `MysqlQueryController` (`index()` renders `mysql/query`, `run()` returns JSON with columns/rows/time/error). Implement `MysqlExportController` (`index()` renders `mysql/import-export`, `export()` streams SQL file download, `import()` accepts uploaded file).
- **Dependencies:** Milestones 4, 5, 6
- **Deliverables:**
  - `app/Http/Controllers/MysqlQueryController.php`
  - `app/Http/Controllers/MysqlExportController.php`

---

## Milestone 11: Routes Registration
- **Status:** Pending
- **Estimated Time:** 30 minutes
- **Actual Time:** _
- **Description:** Add the complete `mysql` route group (as defined above) to `routes/web.php` inside the `auth` middleware group. Add all new controller `use` imports at the top of the file.
- **Dependencies:** Milestones 7–10
- **Deliverables:**
  - `routes/web.php` updated with mysql route group

---

## Milestone 12: AppController — MySQL Entry Update
- **Status:** Pending
- **Estimated Time:** 30 minutes
- **Actual Time:** _
- **Description:** Inject `MysqlServiceInterface` into `AppController`. Update the `mysql` registry entry so `installed` reflects `$this->mysqlService->isInstalled()` and `url` points to `'/mysql'`. Run Pint + PHPStan after changes.
- **Dependencies:** Milestone 2, Milestone 7
- **Deliverables:**
  - `app/Http/Controllers/AppController.php` updated

---

## Milestone 13: MysqlLayout & MysqlNav (Frontend)
- **Status:** Pending
- **Estimated Time:** 1 hour
- **Actual Time:** _
- **Description:** Create the layout and nav components following the exact Valet pattern. Nav tabs: Overview, Databases, Users, Query, Import/Export, Settings.
- **Dependencies:** Milestone 11 (routes needed for correct hrefs)
- **Deliverables:**
  - `resources/js/layouts/mysql-layout.jsx`
  - `resources/js/components/mysql/mysql-nav.jsx`
    - Links: Overview `/mysql`, Databases `/mysql/databases`, Users `/mysql/users`, Query `/mysql/query`, Import/Export `/mysql/import-export`, Settings `/mysql/settings`
    - Icons from lucide-react: `LayoutDashboard`, `Database`, `Users`, `Terminal`, `ArrowDownUp`, `Settings2`

---

## Milestone 14: Overview Page (mysql/overview.jsx)
- **Status:** Pending
- **Estimated Time:** 1.5 hours
- **Actual Time:** _
- **Description:** Render a status dashboard showing: MySQL installed badge, running/stopped status with color indicator, version string, current connection host:port, Start/Stop/Restart buttons (disabled when not installed), and a "Not installed" alert when MySQL is absent.
- **Dependencies:** Milestone 13
- **Deliverables:**
  - `resources/js/pages/mysql/overview.jsx`

---

## Milestone 15: Databases Page (mysql/databases.jsx)
- **Status:** Pending
- **Estimated Time:** 2 hours
- **Actual Time:** _
- **Description:** List all databases in a table (name, charset, collation). Actions per row: browse tables (navigates to `/mysql/databases/{name}/tables`), export (download link), drop (confirm dialog). Top-right: Create Database button (dialog with name, charset, collation fields).
- **Dependencies:** Milestone 13
- **Deliverables:**
  - `resources/js/pages/mysql/databases.jsx`

---

## Milestone 16: Tables Page (mysql/tables.jsx)
- **Status:** Pending
- **Estimated Time:** 1.5 hours
- **Actual Time:** _
- **Description:** Show table list for a selected database. Columns: table name, engine, row count (approx), data size, index size, comment. Breadcrumb shows `Databases > {database}`. No mutation actions in Phase 2 (read-only browse).
- **Dependencies:** Milestone 15
- **Deliverables:**
  - `resources/js/pages/mysql/tables.jsx`

---

## Milestone 17: Users Page (mysql/users.jsx)
- **Status:** Pending
- **Estimated Time:** 2 hours
- **Actual Time:** _
- **Description:** List all MySQL users in a table (user, host). Actions: view/edit grants (expands inline or navigates to grants panel), drop user (confirm dialog). Create User button opens a dialog (username, host, password). Grants view shows current privileges per database with Grant/Revoke toggles.
- **Dependencies:** Milestone 13
- **Deliverables:**
  - `resources/js/pages/mysql/users.jsx`

---

## Milestone 18: Query Runner Page (mysql/query.jsx)
- **Status:** Pending
- **Estimated Time:** 2 hours
- **Actual Time:** _
- **Description:** A textarea (or `<pre contentEditable>`) for SQL input. Database selector dropdown populated from the databases list. Run button submits via `router.post`. Results area shows a scrollable table with column headers and rows, or an error message. Display execution time. Show affected rows count for non-SELECT statements.
- **Dependencies:** Milestone 13
- **Deliverables:**
  - `resources/js/pages/mysql/query.jsx`

---

## Milestone 19: Import/Export Page (mysql/import-export.jsx)
- **Status:** Pending
- **Estimated Time:** 1.5 hours
- **Actual Time:** _
- **Description:** Two sections — Export: database selector + Download SQL button (anchor download). Import: database selector + file picker (`accept=".sql,.txt"`) + Upload button. Show success/error flash. Mirrors the Valet databases import/export UX.
- **Dependencies:** Milestone 13
- **Deliverables:**
  - `resources/js/pages/mysql/import-export.jsx`

---

## Milestone 20: Settings Page & Tests
- **Status:** Pending
- **Estimated Time:** 2 hours
- **Actual Time:** _
- **Description:** Settings page at `mysql/settings.jsx` with a form (host, port, username, password). "Test Connection" button shows inline success/error without full page reload (JSON endpoint). Save button persists to `mysql_connections` table. Write feature tests for MysqlController, MysqlDatabaseController, and MysqlQueryController (mock the service). Run Pint + PHPStan across all new PHP files.
- **Dependencies:** Milestones 7–19
- **Deliverables:**
  - `resources/js/pages/mysql/settings.jsx`
  - `tests/Feature/MysqlControllerTest.php`
  - `tests/Feature/MysqlDatabaseControllerTest.php`
  - `tests/Feature/MysqlQueryControllerTest.php`
  - All PHP files pass `pint --dirty` and `composer stan`

---

## Progress Summary
- **Completion:** 0% (0/20 milestones)
- **Completed:** None
- **Current Focus:** Not started
- **Remaining:** All 20 milestones

## Phase Groupings

| Phase | Milestones | Focus |
|-------|-----------|-------|
| Phase 1 — Setup & Status | 1, 2, 6 (partial), 7, 11, 12, 13, 14 | Service contract, status dashboard, connection settings, routing, nav |
| Phase 2 — Databases & Tables | 3, 6 (CreateMysqlDatabaseRequest), 8, 15, 16 | DB CRUD, table browser |
| Phase 3 — Users & Permissions | 4 (users/grants), 6 (user requests), 9, 17 | User management, grant/revoke UI |
| Phase 4 — Import/Export & Query | 5, 6 (import/query requests), 10, 18, 19, 20 | Dump/restore, SQL runner, settings page, tests |

## Critical Path
Milestones 1 → 2 → 3 → 4 → 5 must be completed sequentially (each service layer builds on the previous).
Milestones 6 and 7 can start in parallel once Milestone 2 is done.
All frontend milestones (13–20) depend on Milestone 11 (routes) being in place.

## Risks & Notes
- **mysqldump path**: May differ between Homebrew MySQL and system MySQL on macOS. Detect via `which mysqldump` in MysqlService constructor.
- **Service start/stop platform difference**: macOS uses `brew services` or `launchctl`; Linux uses `systemctl`. Detect OS in MysqlService and branch accordingly.
- **Password security**: The `mysql_connections.password` column should be encrypted at rest using Laravel's `encrypted` cast on the model.
- **Raw query runner safety**: Add a configurable max execution time (default 30s). Consider flagging destructive statements (DROP, TRUNCATE, DELETE without WHERE) with a confirmation prompt on the frontend before submission.
- **Large imports**: File upload size limit in NativePHP may need adjustment in `php.ini` or NativePHP's electron config for files > 50 MB.

## Change Log
- 2026-03-26 00:00: Initial plan created
