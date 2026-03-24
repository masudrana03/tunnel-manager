# TunnelManager — Claude Instructions

## Project Overview

TunnelManager is a cross-platform desktop application built with **NativePHP + Laravel 12 + React 18 + Inertia.js v2**. It manages Cloudflare Tunnels across local development projects — start/stop tunnels, persistent domains, system tray access, live logs.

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
    │       ├── CloudflaredService  — wraps Symfony Process
    │       ├── ProjectController   — CRUD for projects
    │       └── TunnelController    — start / stop / status
    │
    └── React + Inertia UI
            ├── Dashboard.jsx       — all projects + live status
            ├── Projects/Create.jsx
            ├── Projects/Edit.jsx
            └── Logs.jsx            — live log viewer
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
```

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
