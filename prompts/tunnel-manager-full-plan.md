# Project: TunnelManager — Full Build Plan
**Created:** 2026-03-24
**Last Updated:** 2026-03-24 00:00
**Progress:** 0% (0/38 milestones complete)

## Overview

Cross-platform desktop app (NativePHP + Electron) for managing Cloudflare Tunnels across local dev projects. Wraps the `cloudflared` CLI via Symfony Process, surfaces status/logs in a React + Inertia UI, and provides system tray controls.

**Stack:** PHP 8.3, Laravel 12, NativePHP/Electron v1.3, Inertia.js v2, React 18, TailwindCSS v4, shadcn/ui, SQLite (embedded), Zustand, PHPStan level 8, Pint.

**Note on current state:** The scaffold exists (NativePHP booted, auth via Fortify, sidebar layout, shadcn/ui components). The existing POS-related migrations/models/controllers are leftover from the reference template and must be removed as part of Phase 1 cleanup.

---

## Phase 1 — Foundation (scaffold, models, CloudflaredService, project CRUD, dashboard)

---

### Milestone 1: Codebase Cleanup
- **Status:** Pending
- **Estimated Time:** 1 hour
- **Actual Time:** _
- **Description:** Strip POS/template leftovers that do not belong in TunnelManager. This is a prerequisite for all other work — routes, sidebar, and nav must reflect the real domain.
- **Dependencies:** None
- **Deliverables:**
  - Delete `app/Http/Controllers/POS/` directory and all controllers inside it
  - Delete `app/Http/Requests/POS/` directory
  - Delete `app/Models/Category.php`, `Customer.php`, `InventoryMovement.php`, `Order.php`, `OrderItem.php`, `Payment.php`, `Product.php`
  - Delete all POS-related migrations (`create_categories_table`, `create_products_table`, `create_customers_table`, `create_orders_table`, `create_order_items_table`, `create_inventory_movements_table`, `create_payments_table`)
  - Delete `database/seeders/PosSeeder.php` and clean `DatabaseSeeder.php`
  - Delete `database/factories/OrderFactory.php`
  - Delete POS page files under `resources/js/pages/admin/pos/`
  - Delete POS component files under `resources/js/components/pos/`
  - Clean `routes/web.php`: remove POS routes, tasks, apps, chats, help-center stubs
  - Clean `resources/js/components/app-sidebar.jsx`: replace placeholder nav items with TunnelManager nav (Dashboard, Projects, Logs, Settings)
  - Replace `resources/js/pages/dashboard.jsx` with a minimal placeholder (no chart/sales data)
  - Run `php artisan test --compact` to confirm nothing is broken

---

### Milestone 2: Database Migrations — Project & TunnelSession
- **Status:** Pending
- **Estimated Time:** 1 hour
- **Actual Time:** _
- **Description:** Create the two core domain tables. Schema must be exact — downstream models, factories, and tests depend on it.
- **Dependencies:** Milestone 1
- **Deliverables:**
  - `database/migrations/xxxx_create_projects_table.php`
    - `id`, `name` (string), `local_port` (unsignedSmallInteger), `hostname` (string, unique), `tunnel_name` (string, unique), `auto_start` (boolean, default false), `timestamps`
  - `database/migrations/xxxx_create_tunnel_sessions_table.php`
    - `id`, `project_id` (FK → projects, cascade delete), `pid` (unsignedInteger, nullable), `status` (string, enum values: `running|stopped|error`, default `stopped`), `started_at` (timestamp, nullable), `stopped_at` (timestamp, nullable), `log_output` (longText, nullable), `timestamps`
  - Run `php artisan migrate` to confirm clean execution

---

### Milestone 3: Eloquent Models & Enums
- **Status:** Pending
- **Estimated Time:** 1.5 hours
- **Actual Time:** _
- **Description:** Create type-safe models with constructor property promotion style, relationships, casts, and a backed enum for tunnel status.
- **Dependencies:** Milestone 2
- **Deliverables:**
  - `app/Enums/TunnelStatus.php` — backed string enum: `Running = 'running'`, `Stopped = 'stopped'`, `Error = 'error'`
  - `app/Models/Project.php`
    - `$fillable`: all columns except `id`/timestamps
    - `$casts`: `auto_start => 'boolean'`
    - Relationship: `tunnelSessions(): HasMany` with return type hint
    - Relationship: `activeTunnelSession(): HasOne` — latest where `status = running`
  - `app/Models/TunnelSession.php`
    - `$fillable`: all columns except `id`
    - `$casts`: `status => TunnelStatus::class`, `started_at => 'datetime'`, `stopped_at => 'datetime'`
    - Relationship: `project(): BelongsTo`
  - `database/factories/ProjectFactory.php` — realistic fake data
  - `database/factories/TunnelSessionFactory.php`
  - Feature test: `tests/Feature/Models/ProjectTest.php` — verifies fillable, casts, relationships, factory

---

### Milestone 4: CloudflaredService
- **Status:** Pending
- **Estimated Time:** 3 hours
- **Actual Time:** _
- **Description:** Central service wrapping `cloudflared` CLI via `Symfony\Component\Process\Process`. All tunnel interactions go through this class — never call Process directly from controllers.
- **Dependencies:** Milestone 3
- **Deliverables:**
  - `app/Services/CloudflaredService.php`
    - Constructor injects `string $cloudflaredBinary` from config
    - `isInstalled(): bool` — runs `which cloudflared` or checks binary path
    - `listTunnels(): array` — runs `cloudflared tunnel list --output json`, returns decoded array
    - `start(string $tunnelName, int $localPort, string $hostname): int` — starts `cloudflared tunnel run` as detached process, returns PID
    - `stop(int $pid): void` — sends SIGTERM, waits up to 5s, then SIGKILL
    - `isRunning(int $pid): bool` — checks `/proc/{pid}` or `posix_kill($pid, 0)`
    - `streamLogs(int $pid): \Generator` — yields lines from process stdout/stderr in real time (used by log streaming endpoint)
    - Full PHPDoc on every method
  - `config/cloudflared.php` — `binary` (default: `cloudflared`), `timeout` (default: 30)
  - `app/Providers/AppServiceProvider.php` — bind `CloudflaredService` as singleton
  - Feature test: `tests/Feature/Services/CloudflaredServiceTest.php`
    - Mock `Process` to avoid real CLI calls
    - Test each method's happy path and error path
    - Test `isInstalled()` returns false when binary not found

---

### Milestone 5: Project CRUD — Backend
- **Status:** Pending
- **Estimated Time:** 2.5 hours
- **Actual Time:** _
- **Description:** Full RESTful resource for projects. Validation lives in Form Requests. Controller uses constructor injection.
- **Dependencies:** Milestone 3
- **Deliverables:**
  - `app/Http/Requests/StoreProjectRequest.php`
    - Rules: `name` required string max 100, `local_port` required integer 1–65535, `hostname` required string unique:projects, `tunnel_name` required string unique:projects, `auto_start` boolean
  - `app/Http/Requests/UpdateProjectRequest.php`
    - Same rules, `unique` ignores current record
  - `app/Http/Controllers/ProjectController.php`
    - `index()`: returns all projects with `activeTunnelSession` eager loaded → `Inertia::render('projects/index')`
    - `create()`: returns `Inertia::render('projects/create')`
    - `store(StoreProjectRequest)`: creates project, redirects to index with flash
    - `edit(Project)`: returns `Inertia::render('projects/edit', ['project' => $project])`
    - `update(UpdateProjectRequest, Project)`: updates, redirects to index with flash
    - `destroy(Project)`: deletes, redirects to index with flash
  - `routes/web.php`: add `Route::resource('projects', ProjectController::class)` inside auth middleware
  - Feature test: `tests/Feature/Controllers/ProjectControllerTest.php`
    - Tests for index, create, store (valid + invalid), edit, update (valid + invalid), destroy

---

### Milestone 6: Project CRUD — Frontend
- **Status:** Pending
- **Estimated Time:** 3 hours
- **Actual Time:** _
- **Description:** React pages for project management. Follow existing component conventions — use shadcn/ui Dialog/Sheet for forms, DataTable pattern for the list.
- **Dependencies:** Milestone 5
- **Deliverables:**
  - `resources/js/pages/projects/index.jsx`
    - Lists all projects in a data table (shadcn DataTable)
    - Columns: Name, Hostname, Local Port, Tunnel Name, Auto-Start badge, Status badge (from `activeTunnelSession`), Actions (Edit / Delete)
    - "Add Project" button links to `projects.create`
  - `resources/js/pages/projects/create.jsx`
    - Form using `useForm` from `@inertiajs/react`
    - Fields: name, local_port, hostname, tunnel_name, auto_start (Switch)
    - Submits to `projects.store`, shows validation errors inline
  - `resources/js/pages/projects/edit.jsx`
    - Pre-populated form, submits to `projects.update`
  - `resources/js/components/projects/project-delete-dialog.jsx`
    - Confirmation AlertDialog, calls `router.delete(route('projects.destroy', id))`
  - Update `resources/js/components/app-sidebar.jsx` to include Projects nav link

---

### Milestone 7: Dashboard — Project Overview
- **Status:** Pending
- **Estimated Time:** 2 hours
- **Actual Time:** _
- **Description:** Replace the placeholder dashboard with the real TunnelManager dashboard showing all projects and their live tunnel status at a glance.
- **Dependencies:** Milestone 5, Milestone 6
- **Deliverables:**
  - `resources/js/pages/dashboard.jsx` — full rewrite
    - Stat bar: total projects, running tunnels count, stopped count, error count
    - Project cards grid — each card shows: name, hostname, local_port, status badge (color-coded), Start/Stop button placeholder (wired in Phase 2)
    - "No projects" empty state with link to create
  - `app/Http/Controllers/DashboardController.php`
    - `index()`: queries projects with `activeTunnelSession`, returns counts and projects to Inertia
  - Update `routes/web.php` to use `DashboardController@index` instead of the closure
  - Feature test: `tests/Feature/Controllers/DashboardControllerTest.php`

---

## Phase 2 — Tunnel Control (start/stop, PID tracking, status polling, UI badges)

---

### Milestone 8: TunnelController — Start / Stop Endpoints
- **Status:** Pending
- **Estimated Time:** 2.5 hours
- **Actual Time:** _
- **Description:** The two most critical backend endpoints. They must be crash-safe — if `cloudflared` fails to start, the session is immediately marked as `error`.
- **Dependencies:** Milestone 4, Milestone 5
- **Deliverables:**
  - `app/Http/Controllers/TunnelController.php`
    - Inject `CloudflaredService` via constructor
    - `start(Project $project): RedirectResponse|JsonResponse`
      - Guard: if project already has a `running` session, return 409
      - Call `CloudflaredService::start()`
      - Create `TunnelSession` with `status = running`, `pid`, `started_at = now()`
      - On exception: create session with `status = error`, log error
      - Return redirect back with flash or JSON for JS polling
    - `stop(Project $project): RedirectResponse|JsonResponse`
      - Guard: no running session → 404
      - Call `CloudflaredService::stop($session->pid)`
      - Update session: `status = stopped`, `stopped_at = now()`
      - Return redirect back with flash or JSON
    - `status(Project $project): JsonResponse`
      - Returns current session status + pid (used by polling)
  - `routes/web.php`
    - `POST /projects/{project}/tunnel/start` → `TunnelController@start` → `tunnel.start`
    - `POST /projects/{project}/tunnel/stop` → `TunnelController@stop` → `tunnel.stop`
    - `GET /projects/{project}/tunnel/status` → `TunnelController@status` → `tunnel.status`
  - Feature test: `tests/Feature/Controllers/TunnelControllerTest.php`
    - Mock `CloudflaredService`
    - Test start: happy path, already running guard, cloudflared throws exception
    - Test stop: happy path, no session guard

---

### Milestone 9: PID Watchdog — Crash Detection Job
- **Status:** Pending
- **Estimated Time:** 2 hours
- **Actual Time:** _
- **Description:** A scheduled job that checks all `running` sessions to see if the PID is still alive. If not, marks the session as `error` and fires a NativePHP notification. This is what makes the status badge self-healing.
- **Dependencies:** Milestone 8
- **Deliverables:**
  - `app/Jobs/WatchdogTunnelSessionsJob.php`
    - Queried: all `TunnelSession` where `status = running`
    - For each: call `CloudflaredService::isRunning($session->pid)`
    - If dead: update `status = error`, `stopped_at = now()`
    - Fire `NativePHP\Notification` with project name + "tunnel crashed"
  - `app/Console/Kernel.php` (or `routes/console.php`): schedule job every minute
  - Feature test: `tests/Feature/Jobs/WatchdogTunnelSessionsJobTest.php`
    - Mock `CloudflaredService::isRunning()` to return false
    - Assert session updated to `error`

---

### Milestone 10: Status Polling — Frontend
- **Status:** Pending
- **Estimated Time:** 2 hours
- **Actual Time:** _
- **Description:** React hook that polls `tunnel.status` every 5 seconds per project on the dashboard. Updates status badges without full page reload.
- **Dependencies:** Milestone 8, Milestone 9
- **Deliverables:**
  - `resources/js/hooks/use-tunnel-status.js`
    - Accepts `projectId` and `initialStatus`
    - Uses `setInterval` (5s) to fetch `route('tunnel.status', projectId)`
    - Returns `{ status, isPolling }`
    - Cleans up interval on unmount
  - `resources/js/components/tunnel/tunnel-status-badge.jsx`
    - Renders color-coded Badge: green for `running`, gray for `stopped`, red for `error`
    - Accepts `status` prop
  - Update `resources/js/pages/dashboard.jsx`
    - Replace static status with `useTunnelStatus` hook
    - Wire Start/Stop buttons to POST `tunnel.start` / `tunnel.stop` via `router.post()`

---

### Milestone 11: Zustand Tunnel Store
- **Status:** Pending
- **Estimated Time:** 1.5 hours
- **Actual Time:** _
- **Description:** Client-side state store for tunnel operations. Prevents redundant polling requests and lets multiple components share tunnel status without prop-drilling.
- **Dependencies:** Milestone 10
- **Deliverables:**
  - `resources/js/stores/tunnel-store.js`
    - State: `{ statuses: Record<projectId, TunnelStatus>, setStatus, bulkSetStatuses }`
    - Used by `useTunnelStatus` hook to cache and share state
  - Update `useTunnelStatus` to read from / write to the store
  - Update Dashboard to hydrate the store from initial Inertia props (avoids first-render flash)

---

## Phase 3 — Live Logs & UX (stdout streaming, clipboard copy, auto-start, crash notifications)

---

### Milestone 12: Log Streaming — Backend (SSE)
- **Status:** Pending
- **Estimated Time:** 3 hours
- **Actual Time:** _
- **Description:** Server-Sent Events endpoint that streams live `cloudflared` output for a running tunnel. Uses `CloudflaredService::streamLogs()` generator. Must flush output properly in NativePHP's embedded server context.
- **Dependencies:** Milestone 8
- **Deliverables:**
  - `app/Http/Controllers/LogController.php`
    - `stream(Project $project): StreamedResponse`
      - Guard: project must have a running session
      - Set headers: `Content-Type: text/event-stream`, `Cache-Control: no-cache`, `X-Accel-Buffering: no`
      - Iterate `CloudflaredService::streamLogs($session->pid)`, yield `data: {line}\n\n`
      - Flush on each line
    - `history(Project $project): InertiaResponse`
      - Returns `Inertia::render('logs/show', ['project' => $project, 'logs' => $session?->log_output])`
  - `routes/web.php`
    - `GET /projects/{project}/logs/stream` → `LogController@stream` → `logs.stream`
    - `GET /projects/{project}/logs` → `LogController@history` → `logs.show`
  - Feature test: `tests/Feature/Controllers/LogControllerTest.php`
    - Test `history` returns correct Inertia page
    - Test `stream` returns 404 when no running session

---

### Milestone 13: Log Viewer — Frontend
- **Status:** Pending
- **Estimated Time:** 2.5 hours
- **Actual Time:** _
- **Description:** Terminal-style log viewer that connects to the SSE stream and renders lines in real time. Includes clipboard copy and auto-scroll.
- **Dependencies:** Milestone 12
- **Deliverables:**
  - `resources/js/pages/logs/show.jsx`
    - Page layout with project name in header
    - Renders `<LogViewer>` component
    - Shows "No active session" state when no running tunnel
  - `resources/js/components/logs/log-viewer.jsx`
    - Opens `EventSource` to `route('logs.stream', projectId)` on mount
    - Appends each SSE `data` line to an array in state (max 1000 lines, drop oldest)
    - Renders in a monospace scrollable container (`ScrollArea` from shadcn)
    - Auto-scrolls to bottom on new lines (unless user has scrolled up)
    - "Clear" button wipes displayed lines
    - Closes `EventSource` on unmount
  - `resources/js/components/logs/log-toolbar.jsx`
    - "Copy All" button — copies full log content via `navigator.clipboard.writeText()`
    - "Download" button — triggers download of log as `.txt` file
    - Project name + status badge
  - `resources/js/hooks/use-event-source.js`
    - Reusable hook encapsulating `EventSource` lifecycle (open, message, error, close)

---

### Milestone 14: Persist Logs to Database
- **Status:** Pending
- **Estimated Time:** 1.5 hours
- **Actual Time:** _
- **Description:** Append streamed log lines to `tunnel_sessions.log_output` so the history page shows past logs even after the tunnel stops.
- **Dependencies:** Milestone 12
- **Deliverables:**
  - `app/Jobs/AppendTunnelLogJob.php`
    - Accepts `TunnelSession $session`, `string $line`
    - Appends `$line` to `log_output` via `DB::raw('CONCAT(log_output, ?)')`
    - Dispatched from `LogController::stream()` on each received line
    - Use `onQueue('logs')` to avoid blocking the stream
  - Feature test: `tests/Feature/Jobs/AppendTunnelLogJobTest.php`

---

### Milestone 15: Auto-Start on App Launch
- **Status:** Pending
- **Estimated Time:** 1.5 hours
- **Actual Time:** _
- **Description:** Projects with `auto_start = true` should have their tunnels started automatically when the NativePHP desktop app boots.
- **Dependencies:** Milestone 8
- **Deliverables:**
  - `app/Jobs/AutoStartTunnelsJob.php`
    - Queries `Project::where('auto_start', true)->get()`
    - For each: checks no running session, calls `CloudflaredService::start()`, creates `TunnelSession`
    - Handles individual failures gracefully (one failing project must not block others)
  - `app/Providers/NativeAppServiceProvider.php` — in `boot()`: dispatch `AutoStartTunnelsJob` after app window opens
  - Feature test: `tests/Feature/Jobs/AutoStartTunnelsJobTest.php`
    - Mock `CloudflaredService`
    - Assert sessions created for auto_start projects only

---

### Milestone 16: Crash Notifications via NativePHP
- **Status:** Pending
- **Estimated Time:** 1 hour
- **Actual Time:** _
- **Description:** When the watchdog detects a crashed tunnel, dispatch a system notification using `Native\Laravel\Facades\Notification`. Also notify on successful start/stop.
- **Dependencies:** Milestone 9, Milestone 15
- **Deliverables:**
  - Extract notification logic into `app/Notifications/TunnelCrashedNotification.php` (plain class, not Laravel Notification — uses `Native\Laravel\Facades\Notification` directly)
  - Update `WatchdogTunnelSessionsJob` to use this
  - `app/Notifications/TunnelStartedNotification.php` — dispatched from `TunnelController::start()`
  - `app/Notifications/TunnelStoppedNotification.php` — dispatched from `TunnelController::stop()`
  - Feature test: `tests/Feature/Notifications/TunnelNotificationsTest.php`

---

## Phase 4 — System Tray (tray menu, start/stop from tray, status icon)

---

### Milestone 17: Tray Icon & Basic Menu
- **Status:** Pending
- **Estimated Time:** 2 hours
- **Actual Time:** _
- **Description:** Initialize the system tray icon in `NativeAppServiceProvider`. The tray must always be present while the app runs. Use a monochrome icon (Electron renders it in the OS-native style).
- **Dependencies:** Milestone 8
- **Deliverables:**
  - `resources/img/tray-icon.png` (16x16 and 32x32 @2x, monochrome)
  - `app/Providers/NativeAppServiceProvider.php`
    - Add `Tray::create(resource_path('img/tray-icon.png'))` in `boot()`
    - Static menu items: "Open TunnelManager" (focuses window), "Quit"
  - Feature test: none required for tray bootstrap (NativePHP facades are hard to unit test; document this)

---

### Milestone 18: Dynamic Tray Menu — Per-Project Items
- **Status:** Pending
- **Estimated Time:** 2.5 hours
- **Actual Time:** _
- **Description:** Build a dynamic tray menu that lists every project with its current status and provides start/stop actions directly from the tray. The menu rebuilds whenever a tunnel status changes.
- **Dependencies:** Milestone 17, Milestone 11
- **Deliverables:**
  - `app/Services/TrayMenuService.php`
    - `build(): void` — queries all projects with `activeTunnelSession`, constructs `Tray::withContextMenu()` items
    - Each project item: label = `[name] — running|stopped`, submenu: "Start" / "Stop" / "View Logs"
    - "Start" dispatches a synchronous `CloudflaredService::start()` call and rebuilds menu
    - "Stop" dispatches `CloudflaredService::stop()` and rebuilds menu
  - Register `TrayMenuService` as singleton in `AppServiceProvider`
  - Call `TrayMenuService::build()` from:
    - `NativeAppServiceProvider::boot()` after initial window open
    - End of `TunnelController::start()` and `TunnelController::stop()`
    - After `WatchdogTunnelSessionsJob` updates a session
  - Feature test: `tests/Feature/Services/TrayMenuServiceTest.php` — mock Tray facade, assert correct menu item count

---

### Milestone 19: Tray Status Icon Changes
- **Status:** Pending
- **Estimated Time:** 1 hour
- **Actual Time:** _
- **Description:** Change the tray icon based on whether any tunnel is running — "all stopped" vs "at least one running" vs "error present".
- **Dependencies:** Milestone 18
- **Deliverables:**
  - `resources/img/tray-icon-active.png` — indicates running tunnel
  - `resources/img/tray-icon-error.png` — indicates error state
  - Update `TrayMenuService::build()` to call `Tray::icon()` based on aggregated status

---

## Phase 5 — Polish (setup wizard, app settings, installers, auto-update)

---

### Milestone 20: cloudflared Not Installed — Setup Wizard
- **Status:** Pending
- **Estimated Time:** 2 hours
- **Actual Time:** _
- **Description:** On first launch, if `CloudflaredService::isInstalled()` returns false, redirect the user to a setup wizard page instead of the dashboard. The wizard shows install instructions per OS.
- **Dependencies:** Milestone 4, Milestone 7
- **Deliverables:**
  - `app/Http/Middleware/RequireCloudflared.php`
    - If `CloudflaredService::isInstalled()` is false and request is not already on `/setup`, redirect to `setup.index`
  - `app/Http/Controllers/SetupController.php`
    - `index()`: `Inertia::render('setup/index', ['platform' => PHP_OS_FAMILY])`
    - `check(): JsonResponse` — re-runs `isInstalled()`, returns `{ installed: bool }`
  - `routes/web.php` — `GET /setup` → `SetupController@index` → `setup.index` (no auth required), `GET /setup/check` → `SetupController@check`
  - `resources/js/pages/setup/index.jsx`
    - Detects `platform` prop, shows OS-specific install commands in a code block
    - "Check Again" button polls `setup.check` every 3 seconds
    - Auto-redirects to dashboard when `installed = true`
  - Register middleware in `bootstrap/app.php` (web group or global, after auth check)
  - Feature test: `tests/Feature/Controllers/SetupControllerTest.php`

---

### Milestone 21: App Settings Page
- **Status:** Pending
- **Estimated Time:** 2 hours
- **Actual Time:** _
- **Description:** A settings page for app-level configuration: custom `cloudflared` binary path, default start behavior, notification preferences.
- **Dependencies:** Milestone 20
- **Deliverables:**
  - `database/migrations/xxxx_create_app_settings_table.php`
    - Simple key-value: `key` (string, PK), `value` (text, nullable)
  - `app/Models/AppSetting.php`
    - Static helpers: `AppSetting::get(string $key, mixed $default = null)`, `AppSetting::set(string $key, mixed $value): void`
  - `app/Http/Controllers/AppSettingsController.php`
    - `edit()`: loads settings, returns Inertia page
    - `update(Request $request)`: validates and saves settings
  - `resources/js/pages/settings/app.jsx`
    - Fields: `cloudflared_binary_path` (text input), `notifications_enabled` (Switch), `auto_start_all` (Switch, overrides per-project setting)
  - Update `routes/web.php` and sidebar nav
  - Feature test: `tests/Feature/Controllers/AppSettingsControllerTest.php`

---

### Milestone 22: Production Build Configuration
- **Status:** Pending
- **Estimated Time:** 2 hours
- **Actual Time:** _
- **Description:** Configure NativePHP build for macOS (.dmg), Windows (.exe), and Linux (.AppImage). Set app metadata, icons, and code-signing stubs.
- **Dependencies:** All previous milestones
- **Deliverables:**
  - `config/nativephp.php` — app id, app name, version, author, copyright
  - `resources/img/icon.png` (1024x1024), `resources/img/icon.ico` (Windows)
  - `boost.json` updated with correct `appId` and `productName`
  - Verify `php artisan native:build --platform=mac` completes without errors
  - Document build commands in README

---

### Milestone 23: Auto-Update Support
- **Status:** Pending
- **Estimated Time:** 2 hours
- **Actual Time:** _
- **Description:** Wire NativePHP's built-in auto-updater to a GitHub Releases endpoint. App checks for updates on launch and shows a native dialog when one is available.
- **Dependencies:** Milestone 22
- **Deliverables:**
  - `config/nativephp.php` — set `updater.enabled = true`, `updater.url` (GitHub releases API)
  - `app/Providers/NativeAppServiceProvider.php`
    - Listen to `\Native\Laravel\Events\App\ApplicationBooted` — trigger update check
    - Listen to `\Native\Laravel\Events\Updater\UpdateAvailable` — show native dialog
  - Feature test: document manual testing steps (auto-update cannot be unit tested without real release endpoint)

---

### Milestone 24: First-Run Database Seeding
- **Status:** Pending
- **Estimated Time:** 45 minutes
- **Actual Time:** _
- **Description:** Ensure `DatabaseSeeder` creates a default admin user on first run so the user is not locked out of the app without a registration flow.
- **Dependencies:** Milestone 2
- **Deliverables:**
  - `database/seeders/DatabaseSeeder.php`
    - Creates one `User` (email from env/config, random secure password printed to artisan output)
    - Idempotent: skips if user already exists
  - Verify `php artisan db:seed` works cleanly after migration

---

## Cross-Cutting Milestones

---

### Milestone 25: PHPStan Level 8 Baseline
- **Status:** Pending
- **Estimated Time:** 2 hours
- **Actual Time:** _
- **Description:** Get PHPStan clean at level 8 across all app code. Establish a clean baseline so CI can enforce it going forward.
- **Dependencies:** All PHP milestones (4–16, 20–24)
- **Deliverables:**
  - `phpstan.neon` — confirm `level: 8`, paths: `app/`, ignores only for NativePHP facades (they lack return type stubs)
  - Run `composer stan` and fix all reported errors
  - Zero ignored errors except documented NativePHP facade issues

---

### Milestone 26: Laravel Pint — Full Codebase Format
- **Status:** Pending
- **Estimated Time:** 30 minutes
- **Actual Time:** _
- **Description:** Run Pint across all PHP files and commit the result. This ensures consistent style before any PRs or reviews.
- **Dependencies:** Milestone 25
- **Deliverables:**
  - Run `vendor/bin/pint`
  - Commit formatted files (no logic changes)

---

### Milestone 27: Full Feature Test Suite — Integration Pass
- **Status:** Pending
- **Estimated Time:** 3 hours
- **Actual Time:** _
- **Description:** Audit all feature tests, fill gaps, and ensure the full suite passes with `php artisan test --compact`. Target: zero skipped tests, 100% of controllers covered.
- **Dependencies:** All feature milestones
- **Deliverables:**
  - `tests/Feature/` — complete coverage for:
    - `ProjectControllerTest` (all 7 actions)
    - `TunnelControllerTest` (start, stop, status)
    - `LogControllerTest` (history, stream guard)
    - `DashboardControllerTest`
    - `SetupControllerTest`
    - `AppSettingsControllerTest`
    - `WatchdogTunnelSessionsJobTest`
    - `AutoStartTunnelsJobTest`
    - `AppendTunnelLogJobTest`
  - All tests use SQLite in-memory (`DB_CONNECTION=sqlite`, `:memory:`)
  - Run `php artisan test --compact` — full green

---

## File & Class Creation Reference

### New Files by Phase

**Phase 1**
- `app/Enums/TunnelStatus.php`
- `app/Models/Project.php`
- `app/Models/TunnelSession.php`
- `app/Services/CloudflaredService.php`
- `app/Http/Controllers/ProjectController.php`
- `app/Http/Controllers/DashboardController.php`
- `app/Http/Requests/StoreProjectRequest.php`
- `app/Http/Requests/UpdateProjectRequest.php`
- `config/cloudflared.php`
- `database/migrations/xxxx_create_projects_table.php`
- `database/migrations/xxxx_create_tunnel_sessions_table.php`
- `database/factories/ProjectFactory.php`
- `database/factories/TunnelSessionFactory.php`
- `resources/js/pages/projects/index.jsx`
- `resources/js/pages/projects/create.jsx`
- `resources/js/pages/projects/edit.jsx`
- `resources/js/components/projects/project-delete-dialog.jsx`

**Phase 2**
- `app/Http/Controllers/TunnelController.php`
- `app/Jobs/WatchdogTunnelSessionsJob.php`
- `resources/js/hooks/use-tunnel-status.js`
- `resources/js/stores/tunnel-store.js`
- `resources/js/components/tunnel/tunnel-status-badge.jsx`

**Phase 3**
- `app/Http/Controllers/LogController.php`
- `app/Jobs/AppendTunnelLogJob.php`
- `app/Jobs/AutoStartTunnelsJob.php`
- `app/Notifications/TunnelCrashedNotification.php`
- `app/Notifications/TunnelStartedNotification.php`
- `app/Notifications/TunnelStoppedNotification.php`
- `resources/js/pages/logs/show.jsx`
- `resources/js/components/logs/log-viewer.jsx`
- `resources/js/components/logs/log-toolbar.jsx`
- `resources/js/hooks/use-event-source.js`

**Phase 4**
- `app/Services/TrayMenuService.php`
- `resources/img/tray-icon.png`
- `resources/img/tray-icon-active.png`
- `resources/img/tray-icon-error.png`

**Phase 5**
- `app/Http/Controllers/SetupController.php`
- `app/Http/Controllers/AppSettingsController.php`
- `app/Http/Middleware/RequireCloudflared.php`
- `app/Models/AppSetting.php`
- `database/migrations/xxxx_create_app_settings_table.php`
- `resources/js/pages/setup/index.jsx`
- `resources/js/pages/settings/app.jsx`

---

## Progress Summary
- **Completion:** 0% (0/27 milestones)
- **Completed:** None
- **Current Focus:** Phase 1 — Foundation
- **Critical Path:** 1 → 2 → 3 → 4 → 5 → 8 → 9 → 10 → 12 → 17 → 18

## Risk Notes
- **NativePHP SSE streaming:** The embedded PHP server (React PHP or similar) in NativePHP may buffer output. The `X-Accel-Buffering: no` header and explicit `flush()` calls are essential — verify early in Milestone 12.
- **Cross-platform PID management:** `posix_kill($pid, 0)` is Unix-only. The `isRunning()` method in `CloudflaredService` needs a Windows fallback using `tasklist`.
- **cloudflared detached process:** Starting a detached `cloudflared` process that survives PHP process exit requires `proc_open` with the right flags, not `Symfony\Process` in default mode. Research this before implementing Milestone 4.
- **Tray icon rendering:** NativePHP Tray icons on macOS must be template images (monochrome PNG with transparency). Test on real hardware early.

## Change Log
- 2026-03-24: Initial plan created (27 milestones, 5 phases)
