# TunnelManager — Claude Instructions

## Project Overview

TunnelManager is a cross-platform desktop application built with **NativePHP + Laravel 12 + React 18 + Inertia.js v2**. It manages Cloudflare Tunnels across local development projects — start/stop tunnels, persistent domains, system tray access, live logs.

---

## Tech Stack & Versions

- **php** — 8.2+
- **laravel/framework** — v12
- **nativephp/electron** — latest
- **inertiajs/inertia-laravel** — v2
- **@inertiajs/react** — v2
- **react** — v18
- **tailwindcss** — v4
- **tightenco/ziggy** — v2
- **phpunit/phpunit** — v11
- **laravel/pint** — v1
- **symfony/process** — (bundled with Laravel)
- **zustand** — for client-side state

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

---

## Testing

- Every change must be tested. Write or update tests, then run them.
- Use `php artisan test --compact` with a specific file or filter.
- Use `php artisan make:test --phpunit {Name}` to create tests.
- Feature tests are preferred over unit tests.
- Never remove tests without approval.
- Run minimal tests; filter by test name when possible.

---

## Code Formatting

- Run `vendor/bin/pint --dirty` after modifying any PHP files.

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
php artisan native:serve        # Run desktop app in dev mode
php artisan native:build        # Build production installer
php artisan test --compact      # Run all tests
vendor/bin/pint --dirty         # Format changed PHP files
yarn run dev                    # Frontend dev server (if needed separately)
yarn run build                  # Build frontend assets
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
