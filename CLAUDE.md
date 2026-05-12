# TunnelManager — Claude Instructions

## Project Overview

TunnelManager is a cross-platform desktop application built with **NativePHP + Laravel 12 + React 18 + Inertia.js v2**. It provides a unified visual interface for local development:

- **Local Development Server** — manage nginx, PHP-FPM, dnsmasq directly
- **Cloudflare Tunnels** — start/stop tunnels, persistent domains, live logs
- **Site Management** — complete site management (link, park, SSL, PHP isolation)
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
    │       │   ├── Native/
    │       │   │   ├── ServerService          — nginx, PHP-FPM, dnsmasq orchestration
    │       │   │   ├── SiteLinkService        — site linking and management
    │       │   │   ├── SiteParkService        — path parking and discovery
    │       │   │   ├── CertificateService     — SSL/TLS certificate generation
    │       │   │   ├── SiteIsolationService   — per-site PHP version management
    │       │   │   ├── NginxConfigManager    — nginx configuration management
    │       │   │   ├── DnsMasqService        — dnsmasq DNS configuration
    │       │   │   ├── PhpFpmService         — PHP-FPM service management
    │       │   │   ├── ProxyService          — nginx proxy management
    │       │   │   ├── CommandService        — Composer, PHP, Artisan execution
    │       │   │   ├── NgrokService          — ngrok tunnel management
    │       │   │   ├── SetupService          — initial installation and setup
    │       │   │   ├── FileSystemHelper      — file operations wrapper
    │       │   │   ├── CloudflaredService    — cloudflared CLI wrapper
    │       │   │   ├── MysqlService          — MySQL database management
    │       │   │   ├── PhpVersionService     — global PHP version switching
    │       │   │   └── ComposerService       — Composer version management
    │       ├── Controllers/
    │       │   ├── DashboardController        — main dashboard, service status
    │       │   ├── ServerController          — nginx, PHP-FPM, dnsmasq control
    │       │   ├── SiteController            — site management (link, park, SSL, PHP)
    │       │   ├── ProxyController           — proxy management
    │       │   ├── MysqlController           — MySQL overview, settings
    │       │   ├── MysqlDatabaseController   — database CRUD
    │       │   ├── MysqlUserController       — user management
    │       │   ├── MysqlQueryController      — SQL query runner
    │       │   ├── TunnelController          — tunnel management
    │       │   ├── SetupController           — installation and configuration
    │       │   ├── LogController             — log streaming
    │       │   ├── DiagnosticsController     — health checks
    │       │   ├── ShareController           — ngrok sharing
    │       │   ├── TerminalController       — command execution
    │       │   ├── EditorController          — editor integration
    │       │   ├── ConfigController          — domain/port configuration
    │       │   └── ProjectController         — project CRUD
    │       └── Models/    — Project, Site, TunnelSession, MysqlConnection, etc.
    │
    └── React + Inertia UI
            ├── Dashboard.jsx       — main app dashboard
            ├── Sites/              — site management pages (7 pages)
            │   ├── index.jsx       — site management
            │   ├── proxies.jsx     — proxy management
            │   ├── logs.jsx        — log viewer
            │   ├── config.jsx      — domain/port configuration
            │   ├── share.jsx       — ngrok sharing
            │   └── terminal.jsx    — command execution
            ├── MySQL/              — MySQL manager pages (7 pages)
            │   ├── overview.jsx    — MySQL overview
            │   ├── databases.jsx   — database management
            │   ├── tables.jsx      — table browser
            │   ├── users.jsx       — user management
            │   ├── query.jsx       — SQL query runner
            │   └── import-export.jsx — import/export
            ├── Settings/
            │   ├── php-composer.jsx — PHP & Composer version switching
            │   └── cloudflare.jsx   — Cloudflare tunnels
            └── Projects/           — project CRUD (planned)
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

### Local Development Server Management (Complete)

Tunnel Manager manages nginx, PHP-FPM, dnsmasq directly without any external dependencies:

| Service | Purpose |
|---------|---------|
| `ServerService` | Core operations: start/stop/restart all services, service status, diagnostics |
| `SiteLinkService` | Sites: link, unlink, SSL, PHP isolation, editor integration |
| `SiteParkService` | Path parking and site discovery |
| `CertificateService` | SSL/TLS certificate generation and management |
| `SiteIsolationService` | Per-site PHP version management |
| `NginxConfigManager` | nginx configuration management |
| `DnsMasqService` | dnsmasq DNS configuration |
| `PhpFpmService` | PHP-FPM service management |
| `ProxyService` | nginx proxy management |
| `SetupService` | Initial installation and environment setup |
| `LogService` | Log streaming (Nginx, PHP-FPM, DnsMasq) via SSE |
| `DiagnosticsService` | Health checks with pass/fail/warn status |
| `CommandService` | Terminal execution for Composer, PHP, Artisan |
| `EditorService` | Open projects in VS Code, PHPStorm, Sublime, Atom |
| `NgrokService` | Ngrok tunnel sharing with URL polling |

### MySQL Manager (Complete — 20/20 milestones)

Standalone MySQL service management:

| Service | Purpose |
|---------|---------|
| `MysqlService` | MySQL operations: connection, databases, tables, users, queries, import/export |

### Version Management Services

| Service | Purpose |
|---------|---------|
| `PhpVersionService` | Global PHP version switching via systemctl |
| `ComposerService` | Composer version management |

---

## Services Pattern

All native services follow the same pattern:
1. **Interface contract** in `app/Contracts/{Feature}ServiceInterface.php`
2. **Implementation** in `app/Services/Native/{Feature}Service.php`
3. **Controller** in `app/Http/Controllers/{Feature}Controller.php`
4. **Routes** under `Route::prefix('supra')` in `routes/web.php`
5. **React page** in `resources/js/pages/supra/{feature}.jsx`

Example: `SiteLinkService` implements `SiteServiceInterface` with methods for `link()`, `unlink()`, `park()`, `secure()`, etc.

---

## MySQL Manager Pattern

MySQL Manager follows the service layer pattern:
1. **Interface contract** in `app/Contracts/MysqlServiceInterface.php`
2. **Implementation** in `app/Services/Native/MysqlService.php`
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
php8.3 artisan route:list --path=supra   # List all Supra routes
php8.3 artisan route:list --path=mysql   # List all MySQL routes
```

---

## Frontend Layouts

| Layout | Purpose | Used By |
|--------|---------|---------|
| `app-layout.jsx` | Main application layout | Dashboard, Settings |
| `supra-layout.jsx` | Supra section navigation | All Supra pages |
| `cloudflare-layout.jsx` | Cloudflare section navigation | Cloudflare pages (planned) |

---

## Implemented Features Summary

### Local Development Server Management — Complete

**Service Management** (4 features)
- Start, stop, restart all services (nginx, PHP-FPM, dnsmasq)
- Real-time service status monitoring
- Service health diagnostics
- Log streaming for all services

**Site Management** (10 features)
- Link sites to specific directories
- Park paths for auto-discovery
- Unlink sites and forget paths
- Browse discovered sites from parked paths
- Secure sites with SSL/TLS
- Unsecure sites
- Per-site PHP version isolation
- Remove PHP isolation
- Open sites in browser
- Copy site URLs to clipboard

**SSL/TLS Management** (3 features)
- Create SSL certificates for sites
- Remove SSL certificates
- Certificate authority management

**PHP Version Management** (3 features)
- Switch global PHP version
- Isolate sites to specific PHP versions
- View PHP version per site

**Proxy Management** (3 features)
- Create nginx proxies to external services
- Remove proxy configurations
- Secure proxies with SSL

**Configuration Management** (3 features)
- Configure custom domain TLD
- Configure custom HTTP port
- Manage configuration settings

**Developer Tools** (8 features)
- Execute Composer commands
- Execute PHP commands
- Execute Artisan commands
- Command history
- Open projects in VS Code
- Open projects in PHPStorm
- Open projects in Sublime Text
- Open projects in Atom

**Sharing & Tunneling** (4 features)
- Share sites via ngrok
- Fetch ngrok share URLs
- Start/stop ngrok tunnels
- Manage Cloudflare tunnels

**Log Management** (3 features)
- View nginx logs
- View PHP-FPM logs
- View dnsmasq logs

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
