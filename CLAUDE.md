# TunnelManager — Claude Instructions

## Project Overview

TunnelManager is a cross-platform desktop application built with **NativePHP + Laravel 12 + React 18 + Inertia.js v2**. It provides a unified visual interface for local development:

- **Cloudflare Tunnels** — start/stop tunnels, persistent domains, live logs
- **Valet Linux+ Manager** — complete GUI replacement for Valet Linux+ CLI (48 features)
- **MySQL Manager** — standalone MySQL service management (20 milestones)
- **PHP & Composer Version Manager** — global PHP switching, Composer management
- **Planned:** Git Manager, Project Hub, System Tray integration

---

## Tech Stack & Versions

- **php** — 8.3 (via Valet isolated PHP 8.3)
- **laravel/framework** — v12
- **nativephp/electron** — v1.3
- **nativephp/laravel** — v1.3
- **inertiajs/inertia-laravel** — v2
- **@inertiajs/react** — v2
- **react** — v18
- **tailwindcss** — v4
- **tightenco/ziggy** — v2
- **phpunit/phpunit** — v11
- **laravel/pint** — v1
- **larastan/larastan** — v3 (PHPStan v2, level 8)
- **symfony/process** — (bundled with Laravel)
- **zustand** — for client-side state

> All PHP commands must be run with `php8.3` or `php8.3 /usr/local/bin/composer`.

---

## Skills Activation

- `inertia-react-development` — activate when working with React pages, forms, navigation, `<Link>`, `useForm`, deferred props.
- `tailwindcss-development` — activate when working with any CSS, styling, layout, or visual changes.

---

## Architecture

```
NativePHP (Electron shell)
    │
    ├── Laravel backend (embedded, SQLite)
    │       ├── Services/
    │       │   ├── CloudflaredService      — cloudflared CLI wrapper (planned)
    │       │   ├── ValetService            — core Valet operations
    │       │   ├── ValetSiteService        — sites, proxies, SSL, PHP isolation
    │       │   ├── ValetInstallationService — install/uninstall Valet
    │       │   ├── ValetDatabaseService    — Valet's MySQL DB management
    │       │   ├── ValetNgrokService       — ngrok sharing
    │       │   ├── ValetProxyCommandService — terminal proxy (Composer/PHP/Artisan)
    │       │   ├── ValetEditorService      — editor integration
    │       │   ├── ValetLogService         — log streaming
    │       │   ├── ValetDiagnosticsService — health checks
    │       │   ├── PhpVersionService       — global PHP version switching
    │       │   ├── ComposerService         — Composer version management
    │       │   └── MysqlService            — standalone MySQL manager
    │       ├── Controllers/
    │       │   ├── ValetController           — dashboard, status, driver info
    │       │   ├── ValetSiteController       — site CRUD, SSL, isolation
    │       │   ├── ValetProxyController      — proxy management
    │       │   ├── ValetDatabaseController   — Valet DB operations
    │       │   ├── ValetNgrokController      — share functionality
    │       │   ├── ValetLogController        — log streaming
    │       │   ├── ValetDiagnosticsController — diagnostics
    │       │   ├── ValetInstallationController — install/uninstall
    │       │   ├── ValetEditorController      — editor integration
    │       │   ├── ValetProxyCommandController — terminal commands
    │       │   ├── ValetConfigController      — domain/port config
    │       │   ├── MysqlController           — MySQL overview, settings
    │       │   ├── MysqlDatabaseController   — database CRUD
    │       │   ├── MysqlUserController       — user management
    │       │   ├── MysqlQueryController      — SQL query runner
    │       │   └── MysqlExportController     — import/export
    │       └── Models/    — Project, TunnelSession, GitProfile, etc.
    │
    └── React + Inertia UI
            ├── Dashboard.jsx       — main app dashboard
            ├── Projects/           — project CRUD (planned)
            ├── Valet/              — Valet manager pages (11 pages)
            │   ├── dashboard.jsx
            │   ├── sites.jsx
            │   ├── proxies.jsx
            │   ├── databases.jsx
            │   ├── logs.jsx
            │   ├── diagnostics.jsx
            │   ├── install.jsx
            │   ├── config.jsx
            │   ├── share.jsx
            │   └── terminal.jsx
            ├── MySQL/              — MySQL manager pages (7 pages)
            │   ├── overview.jsx
            │   ├── databases.jsx
            │   ├── tables.jsx
            │   ├── users.jsx
            │   ├── query.jsx
            │   ├── import-export.jsx
            │   └── settings.jsx
            └── Settings/
                ├── php-composer.jsx — PHP & Composer version switching
                └── cloudflare.jsx   — Cloudflare tunnels (planned)
```

---

## Key Models

### Project
Stores per-project tunnel configuration.
- `name` — human label
- `local_port` — port the local app runs on
- `hostname` — full domain (`dev.yourdomain.com`)
- `tunnel_name` — cloudflared named tunnel identifier
- `auto_start` — boolean, start on app launch

### TunnelSession
Tracks active tunnel processes.
- `project_id` — FK to projects
- `pid` — OS process ID
- `status` — enum: `running | stopped | error`
- `started_at`, `stopped_at`
- `log_output` — captured stdout/stderr

---

## CloudflaredService

Central service wrapping all `cloudflared` CLI interactions via Symfony Process.

Key methods:
- `isInstalled(): bool`
- `listTunnels(): array`
- `start(string $tunnelName): int` — returns PID
- `stop(int $pid): void`
- `isRunning(int $pid): bool`
- `streamLogs(int $pid): \Generator`

---

## Implemented Services

### Valet Linux+ Manager (Complete — 48/48 features)

All Valet Linux+ CLI commands have visual equivalents. Implemented services:

| Service | Purpose |
|---------|---------|
| `ValetService` | Core operations: install status, version, service control, diagnostics |
| `ValetSiteService` | Sites: link, unlink, park, forget, SSL, PHP isolation, proxies |
| `ValetInstallationService` | Install/uninstall/reinstall Valet Linux+ |
| `ValetDatabaseService` | Valet's MySQL integration: list, create, drop, export, import, reset |
| `ValetNgrokService` | Ngrok tunnel sharing with URL polling |
| `ValetProxyCommandService` | Terminal proxy for Composer, PHP, Artisan commands |
| `ValetEditorService` | Open projects in VS Code, PHPStorm, Sublime, Atom |
| `ValetLogService` | Log streaming (Nginx, PHP-FPM, DnsMasq) via SSE |
| `ValetDiagnosticsService` | Health checks with pass/fail/warn status |

### MySQL Manager (Complete — 20/20 milestones)

Standalone MySQL service management, independent from Valet:

| Service | Purpose |
|---------|---------|
| `MysqlService` | MySQL operations: connection, databases, tables, users, queries, import/export |

### Version Management Services

| Service | Purpose |
|---------|---------|
| `PhpVersionService` | Global PHP version switching via Valet |
| `ComposerService` | Composer version management via Valet |

---

## Valet Services Pattern

All Valet services follow the same pattern:
1. **Interface contract** in `app/Contracts/Valet{Feature}ServiceInterface.php`
2. **Implementation** in `app/Services/Valet{Feature}Service.php`
3. **Controller** in `app/Http/Controllers/Valet{Feature}Controller.php`
4. **Routes** under `Route::prefix('valet')` in `routes/web.php`
5. **React page** in `resources/js/pages/valet/{feature}.jsx`

Example: `ValetSiteService` implements `ValetSiteServiceInterface` with methods for `link()`, `unlink()`, `park()`, `secure()`, etc.

---

## MySQL Manager Pattern

MySQL Manager follows the service layer pattern:
1. **Interface contract** in `app/Contracts/MysqlServiceInterface.php`
2. **Implementation** in `app/Services/MysqlService.php`
3. **Controllers** for each feature area (database, user, query, export)
4. **Routes** under `Route::prefix('mysql')` in `routes/web.php`
5. **React pages** in `resources/js/pages/mysql/{feature}.jsx`

All MySQL operations support:
- Encrypted password storage via `$casts = ['password' => 'encrypted']`
- Platform detection (macOS Homebrew vs Linux systemctl)
- Graceful error handling with user-friendly messages

---

## Conventions

- Follow all existing code conventions. Check sibling files before writing new ones.
- Use PHP 8 constructor property promotion.
- Always use explicit return type declarations.
- Use Form Request classes for all validation — never inline in controllers.
- Prefer `Model::query()` over `DB::` raw queries.
- Use Eloquent relationships with return type hints.
- Eager load to prevent N+1 queries.
- Use named routes and `route()` for URL generation.
- Use queued jobs for any time-consuming operations.
- Never use `env()` outside of config files.

---

## PHP Rules

- Always use curly braces for control structures, even single-line.
- Use PHPDoc blocks, not inline comments.
- Enum keys should be TitleCase.
- All classes must be `final` unless designed for extension.
- Always use strict types (`declare(strict_types=1)`).
- Use `===` / `!==` for comparisons (strict).
- Import all classes, constants, and functions via `use` (no inline FQCNs).
- Use `mb_*` string functions over their non-mb equivalents.
- Use `DateTimeImmutable` instead of `DateTime`.
- No `else` after `return`/`throw` (`no_superfluous_elseif`, `no_useless_else`).
- One statement per line.
- Class element order: traits → constants → properties → construct → destruct → magic → phpunit → abstract methods → public static → public → protected static → protected → private static → private.

---

## Code Formatting

- `pint.json` is configured with the `laravel` preset plus strict custom rules.
- Run `vendor/bin/pint --dirty` after modifying any PHP files.

---

## Static Analysis (PHPStan / Larastan)

- **Tool:** `larastan/larastan` (Larastan v3 + PHPStan v2), config in `phpstan.neon`.
- **Level:** 8 — the senior-developer standard. All new code must pass at this level.
- **Run:** `composer stan` or `vendor/bin/phpstan analyse --memory-limit=512M`.
- **Run after every change** to PHP files alongside Pint.

### Rules enforced at level 8

- All method parameters and return types must be fully typed — no `mixed` without justification.
- Nullable types must be explicitly handled before access (`$model?->property` or null-checked).
- No dead code, unreachable branches, or always-true/always-false conditions.
- Array shapes must be typed where possible; avoid bare `array` types.
- Generics on collections must be specified (e.g. `Collection<int, User>`).
- No accessing properties or calling methods on potentially-null values.
- Union types must be narrowed before use.

### What NOT to do

- Never suppress errors with `@phpstan-ignore` unless there is a genuine false positive — document why with a comment.
- Never lower the level to pass analysis; fix the code instead.
- Never use `mixed` as a lazy escape hatch.

---

## Testing

- Every change must be tested. Write or update tests, then run them.
- Use `php artisan test --compact` with a specific file or filter.
- Use `php artisan make:test --phpunit {Name}` to create tests.
- Feature tests are preferred over unit tests.
- Never remove tests without approval.
- Run minimal tests; filter by test name when possible.

---

## NativePHP Specifics

- Use `Native\Laravel\Facades\Window` for window management.
- Use `Native\Laravel\Facades\Tray` for system tray.
- Use `Native\Laravel\Facades\Clipboard` for clipboard access.
- Use `Native\Laravel\Facades\Notification` for system notifications.
- App lifecycle hooks live in `app/Providers/NativeAppServiceProvider.php`.
- The app ships with SQLite — never assume an external database.
- Process management (start/stop cloudflared) must handle crashes gracefully and update `TunnelSession.status` accordingly.

---

## Development Commands

```bash
php8.3 artisan native:serve --installer=yarn   # Run desktop app in dev mode
php8.3 artisan native:build                   # Build production installer
php8.3 artisan test --compact      # Run all tests
php8.3 vendor/bin/pint --dirty     # Format changed PHP files
php8.3 /usr/local/bin/composer stan  # PHPStan static analysis (level 8)
yarn dev                             # Frontend dev server (if needed separately)
yarn build                           # Build frontend assets
php8.3 artisan route:list --path=valet   # List all Valet routes
php8.3 artisan route:list --path=mysql   # List all MySQL routes
```

---

## Frontend Layouts

| Layout | Purpose | Used By |
|--------|---------|---------|
| `app-layout.jsx` | Main application layout | Dashboard, Settings |
| `valet-layout.jsx` | Valet section navigation | All Valet pages |
| `cloudflare-layout.jsx` | Cloudflare section navigation | Cloudflare pages (planned) |

---

## Implemented Features Summary

### Valet Linux+ Manager — 48/48 Features (100%)

**Phase 0** — Installation Management (3 features)
- Install, uninstall, reinstall Valet Linux+

**Phase 1** — Foundation (4 features)
- Start, stop, restart, status, domain display

**Phase 2** — Site Management (5 features)
- Park, link, unlink, paths, forget

**Phase 3** — SSL/TLS (2 features)
- Secure, unsecure (per site and proxy)

**Phase 4** — PHP Versioning (3 features)
- Global PHP switch, per-site isolation, unisolate

**Phase 5** — Service Proxying (2 features)
- Proxy, unproxy

**Phase 6** — Logging (1 feature)
- View and stream logs (Nginx, PHP-FPM, DnsMasq)

**Phase 7** — Diagnostics (1 feature)
- Health checks and troubleshooting

**Phase 8** — Database Management (7 features)
- DB:Configure, DB:Create, DB:Drop, DB:Export, DB:Import, DB:List, DB:Reset

**Phase 9** — Browser Integration (1 feature)
- Open site in default browser

**Phase 10** — Ngrok Sharing (2 features)
- Share site, fetch share URL

**Phase 11** — Driver Detection (2 features)
- Current driver, PHP binary path

**Phase 12** — Command Proxies (2 features + Artisan bonus)
- Composer proxy, PHP proxy, Artisan proxy

**Phase 13** — Editor Integration (4 features)
- VS Code, PHPStorm, Sublime, Atom

**Phase 14** — Utilities (2 features)
- Update Valet, check for updates

**Phase 15** — Configuration (2 features)
- Set custom port, change default TLD

### MySQL Manager — 20/20 Milestones (100%)

1. Connection settings with test button
2. Service status overview
3. Service control (start/stop/restart)
4. Database list with size/table counts
5. Create database
6. Drop database with confirmation
7. Export database to SQL file
8. Import database from SQL file
9. Reset database (drop + recreate)
10. Table browser per database
11. User list with privileges
12. Create user
13. Drop user
14. Grant privileges
15. Revoke privileges
16. SQL query runner
17. Query results table
18. Query history
19. Import/export UI
20. Encrypted password storage

---

## Build Phases

1. **Phase 1** — Foundation: scaffold, migrations, CloudflaredService, project CRUD, dashboard
2. **Phase 2** — Tunnel control: start/stop, PID tracking, status polling, UI badges
3. **Phase 3** — Live logs & UX: stdout streaming, clipboard copy, auto-start, crash notifications
4. **Phase 4** — System tray: tray menu per project, start/stop from tray, status icon
5. **Phase 5** — Polish: setup wizard, app settings, installers, auto-update

---

## Replies

- Be concise — focus on what matters, skip obvious details.
