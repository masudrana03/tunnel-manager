# TunnelManager — Full Implementation Plan

> Stack: Laravel 12 · NativePHP 1.3 · Inertia.js v2 · React 19 · Tailwind v4 · SQLite

---

## Goal

A cross-platform desktop app (Linux-first) that manages:

- Cloudflare Tunnels — start/stop, single-domain switching, live logs
- Valet Linux Plus — sites, services, PHP versions, SSL, databases ✅ **Complete**
- MySQL Manager — standalone MySQL service management ✅ **Complete**
- PHP Version Manager — install/remove versions, extensions, FPM, php.ini
- Git Manager — profiles, SSH keys, project discovery, offline clone
- Server Project Manager — scan, discover, pin, and launch all local projects

---

## Architecture

```plaintext
NativePHP (Electron shell)
    │
    ├── Laravel 12 backend (embedded SQLite)
    │       ├── Services/  — CloudflaredService, ValetService, GitService
    │       ├── Controllers/ — ProjectController, TunnelController, etc.
    │       ├── Jobs/      — WatchdogJob, LogStreamJob
    │       └── Models/    — Project, TunnelSession, GitProfile, ...
    │
    └── React 19 + Inertia v2 UI
            ├── Dashboard.jsx
            ├── Projects/
            ├── Tunnels/
            ├── Valet/
            ├── PHP/
            ├── Git/
            └── Settings/
```

---

## Database Schema

### `projects`

| column | type | notes |
| --- | --- | --- |
| id | bigint PK | |
| name | string | human label |
| local_port | unsignedSmallInt | port Valet/app runs on |
| hostname | string | `dev.yourdomain.com` |
| tunnel_name | string nullable | cloudflared named tunnel |
| valet_site | string nullable | `myapp.test` |
| auto_start | boolean | default false |
| pinned | boolean | default false |
| notes | text nullable | quick notes |
| created_at / updated_at | timestamps | |

### `tunnel_sessions`

| column | type | notes |
| --- | --- | --- |
| id | bigint PK | |
| project_id | FK → projects | |
| pid | unsignedInt nullable | OS process ID |
| status | enum | `running\|stopped\|error` |
| started_at | timestamp nullable | |
| stopped_at | timestamp nullable | |
| log_output | longText nullable | captured stdout/stderr |

### `tunnel_configs`

| column | type | notes |
| --- | --- | --- |
| id | bigint PK | |
| label | string | e.g. "Production", "Client Demo" |
| domain | string | the single stable domain |
| active_project_id | FK → projects nullable | currently pointed project |
| tunnel_id | string | cloudflared tunnel UUID |
| credentials_path | string | path to .json credentials |
| created_at / updated_at | timestamps | |

### `git_profiles`

| column | type | notes |
| --- | --- | --- |
| id | bigint PK | |
| name | string | "Work", "Personal" |
| git_name | string | git user.name |
| git_email | string | git user.email |
| ssh_key_path | string nullable | |
| signing_key | string nullable | GPG key |
| is_active | boolean | |

### `app_settings`

| column | type | notes |
| --- | --- | --- |
| key | string PK | |
| value | text | |

---

## Phase 1 — Foundation

Basic project CRUD + cloudflared service wrapper + dashboard skeleton.

### Phase 1 — Backend

- [ ] `TunnelStatus` enum — `Running`, `Stopped`, `Error`
- [ ] `Project` model with relationships and casts
- [ ] `TunnelSession` model
- [ ] `CloudflaredService`
  - `isInstalled(): bool`
  - `listTunnels(): array`
  - `start(Project $project): int` — returns PID
  - `stop(int $pid): void`
  - `isRunning(int $pid): bool`
  - `getLogs(int $pid): string`
- [ ] `ProjectController` — index, create, store, edit, update, destroy
- [ ] `StoreProjectRequest` / `UpdateProjectRequest` form requests
- [ ] Routes: resource `/projects`
- [ ] Seeders: 3 demo projects

### Phase 1 — Frontend

- [ ] Layout — sidebar nav, topbar, content area
- [ ] `Dashboard.jsx` — stat cards (total, running, stopped, error)
- [ ] `Projects/Index.jsx` — sortable table with status badges
- [ ] `Projects/Create.jsx` — form
- [ ] `Projects/Edit.jsx` — form
- [ ] `Projects/Delete` — inline confirm modal

---

## Phase 2 — Tunnel Control

Start/stop tunnels, PID tracking, status polling, single-domain switching.

### Phase 2 — Backend

- [ ] `TunnelConfig` model
- [ ] `TunnelController`
  - `start(Project $project): JsonResponse`
  - `stop(Project $project): JsonResponse`
  - `status(Project $project): JsonResponse`
  - `switchDomain(TunnelConfig $config, Project $project): JsonResponse`
- [ ] `WatchdogJob` — dispatched every 10s, checks PIDs, marks crashed sessions as `error`
- [ ] `UpdateTunnelConfigAction` — rewrites `~/.cloudflared/config.yml` with new `httpHostHeader`
- [ ] Routes: `POST /tunnels/{project}/start`, `POST /tunnels/{project}/stop`, `GET /tunnels/{project}/status`, `POST /tunnel-configs/{config}/switch`

### Phase 2 — Frontend

- [ ] Zustand `useTunnelStore` — `{ sessions: Record<id, status>, setStatus, refresh }`
- [ ] `useStatusPoller` hook — polls `/tunnels/{id}/status` every 5s
- [ ] Status badge component — green/red/yellow pill
- [ ] Start / Stop button with loading state
- [ ] `TunnelConfigs/Index.jsx` — list configs, show active project
- [ ] Single-domain switcher — dropdown to pick which project `domain.com` points to

---

## Phase 3 — Live Logs & UX

Real-time log streaming, auto-start, crash notifications.

### Phase 3 — Backend

- [ ] `LogController@stream` — SSE endpoint, reads from `proc_open` stdout
- [ ] Persist logs to `tunnel_sessions.log_output` on session end
- [ ] `AutoStartAction` — on NativePHP boot, start all `auto_start = true` projects
- [ ] `CrashNotification` — NativePHP `Notification` on watchdog detecting crash

### Phase 3 — Frontend

- [ ] `Logs.jsx` — terminal-style viewer (dark bg, monospace, auto-scroll)
- [ ] `useLogStream` hook — `EventSource` to SSE endpoint
- [ ] Copy log to clipboard button
- [ ] Download log as `.txt` button
- [ ] Log level color coding — INFO (white), WARN (yellow), ERROR (red)
- [ ] Auto-start toggle on project edit form

---

## Phase 4 — System Tray

Tray icon, per-project start/stop from tray, dynamic status icon.

- [ ] Basic tray — icon + "Open TunnelManager" + "Quit"
- [ ] Dynamic tray menu — each project listed with start/stop action
- [ ] Tray icon states — idle (grey), running (green), error (red)
- [ ] Show running count badge in tray tooltip
- [ ] Tray click → focus/open app window

---

## Phase 5 — Valet Linux Plus Manager ✅ **COMPLETE**

Full GUI for `valet-linux-plus` — install, sites, services, SSL, PHP, DB.

> **Status:** ✅ 48/48 features implemented (100%)
> **Detailed Plan:** See `prompts/valet-replacement-plan.md` for comprehensive implementation details covering all 15 Valet Linux+ services.
>
> **Implemented:** 2026-03-26 — All services, controllers, routes, and frontend pages complete.

### Phase 5 — Service Layer

`ValetService` methods:

- `isInstalled(): bool`
- `getVersion(): string`
- `domain(): string`
- `getServiceStatus(): array`
- `startDaemons(): void`
- `stopDaemons(): void`
- `restartDaemons(): void`
- `getLogs(string $service): string`
- `runDiagnostics(): array`

`ValetSiteService` methods:

- `listLinkedSites(): array`
- `listParkedPaths(): array`
- `listProxies(): array`
- `link(string $path, string $name): void`
- `unlink(string $name): void`
- `park(string $path): void`
- `forget(string $path): void`
- `secure(string $site): void`
- `unsecure(string $site): void`
- `isolate(string $site, string $phpVersion): void`
- `unisolate(string $site): void`
- `proxy(string $name, string $url): void`
- `unproxy(string $name): void`

### Phase 5 — Backend

- [x] `ValetController` — dashboard + daemon endpoints
- [x] `ValetSiteController` — link/unlink/park/secure/isolate
- [x] `ValetProxyController` — proxy management
- [x] `ValetLogController` — log streaming via SSE
- [x] `ValetServiceInterface` + `ValetSiteServiceInterface` contracts
- [x] Migrations: `valet_sites`, `valet_parked_paths`, `valet_proxies`

### Phase 5 — Frontend

- [x] `Valet/Dashboard.jsx` — service statuses (nginx, php-fpm, dnsmasq)
- [x] `Valet/Sites.jsx` — linked + parked sites table with SSL badge, PHP version, quick actions
- [x] `Valet/Proxies.jsx` — proxy list with create/delete
- [x] `Valet/Logs.jsx` — terminal-style log viewer with SSE
- [x] `Valet/Diagnostics.jsx` — health check list with pass/fail status
- [x] Sidebar: Valet section with Dashboard, Sites, Proxies, Logs, Diagnostics

---

## Phase 5.5 — MySQL Manager ✅ **COMPLETE**

Standalone MySQL service management — independent from Valet's database features.

> **Status:** ✅ 20/20 milestones implemented (100%)
> **Detailed Plan:** See `prompts/mysql-manager-plan.md` for complete implementation details.
>
> **Implemented:** 2026-03-26 — All services, controllers, routes, and frontend pages complete.

### Features Implemented

- MySQL connection settings with test connection
- Service status and control (start/stop/restart)
- Database CRUD (create, list, drop)
- Database import/export
- SQL query runner with results table
- User management with privileges
- SSL for sites and proxies

---

## Phase 6 — PHP Version Manager

Install/remove PHP versions, manage extensions, edit php.ini, control FPM.

### Phase 6 — Service Layer

`PhpVersionService` methods:

- `listInstalled(): array`
- `install(string $version): void`
- `uninstall(string $version): void`
- `listExtensions(string $version): array`
- `enableExtension(string $version, string $ext): void`
- `disableExtension(string $version, string $ext): void`
- `getIniPath(string $version): string`
- `readIni(string $version): array`
- `writeIni(string $version, array $values): void`
- `restartFpm(string $version): void`
- `fpmStatus(string $version): string`

### Phase 6 — Frontend

- [ ] `PHP/Index.jsx` — installed versions with install/uninstall buttons
- [ ] `PHP/Extensions.jsx` — extension list per version, toggle enable/disable
- [ ] `PHP/IniEditor.jsx` — key-value form for common php.ini settings + raw editor
- [ ] `PHP/FPM.jsx` — start/stop/restart FPM per version, pool config editor

---

## Phase 7 — Git Manager

Multiple git profiles, SSH key management, project discovery, offline clone.

### Phase 7 — Service Layer

`GitService` methods:

- `isInstalled(): bool`
- `globalConfig(): array`
- `setGlobalConfig(array $values): void`
- `listSshKeys(): array`
- `generateSshKey(string $label, string $type, string $passphrase): string`
- `testSshConnection(string $host): bool`
- `scanForRepos(array $paths): array`
- `clone(string $url, string $dest, array $options): void`

### Phase 7 — Backend

- [ ] `GitProfile` model + migrations
- [ ] `GitProfileController` — CRUD
- [ ] `GitScanController` — scan paths, return repo list
- [ ] `GitCloneJob` — queued, clones repo + runs post-clone actions

### Phase 7 — Frontend

- [ ] `Git/Profiles.jsx` — list profiles, active indicator, set active button
- [ ] `Git/ProfileForm.jsx` — create/edit profile (name, email, SSH key, GPG)
- [ ] `Git/SshKeys.jsx` — list keys, generate new, copy public key, test connection
- [ ] `Git/Repos.jsx` — discovered repos table (path, remote, branch, last commit, status)
- [ ] `Git/Clone.jsx` — clone form (URL, dest, branch, shallow, post-clone actions)

---

## Phase 8 — Server Project Manager

Scan all local projects, pin, quick-launch, unified hub.

### Phase 8 — Backend

- [ ] `ProjectScanService` — walk configured paths, detect project type by markers
- [ ] `ProjectScanController` — trigger scan, return results
- [ ] `app_settings` — store scan paths, exclude patterns

### Phase 8 — Frontend

- [ ] `ServerProjects/Index.jsx` — full list, sortable, filterable, searchable
- [ ] `ServerProjects/Detail.jsx` — slide-in drawer: git, valet, tunnel, .env count, notes, scripts
- [ ] Pin/unpin, drag-reorder pinned projects
- [ ] Quick actions: open in VSCode/PHPStorm, open URL, start tunnel, open terminal
- [ ] `Ctrl+P` fuzzy project switcher overlay
- [ ] `Ctrl+K` command palette

---

## Phase 9 — Settings & Polish

- [ ] Setup wizard — detect cloudflared, valet, git on first run
- [ ] `Settings/General.jsx` — cloudflared binary path, scan paths, notifications toggle
- [ ] `Settings/Appearance.jsx` — light / dark / system theme
- [ ] `Settings/Keybindings.jsx` — all configurable shortcuts
- [ ] Production build config — Linux `.deb`, `.AppImage`, macOS `.dmg`, Windows `.exe`
- [ ] Auto-update via GitHub Releases (NativePHP `Updater`)
- [ ] Notification history log page

---

## Cloudflare Single-Domain Architecture

The key insight: one stable domain, any project at a time.

```yaml
# ~/.cloudflared/config.yml (managed by TunnelManager)
tunnel: <tunnel-uuid>
credentials-file: ~/.cloudflared/<tunnel-uuid>.json

ingress:
  - hostname: domain.com
    service: http://localhost:80
    originRequest:
      httpHostHeader: "active-project.test"   # TunnelManager updates this
  - service: http_status:404
```

Flow:

1. User selects project to share — TunnelManager writes new `httpHostHeader`
2. Restarts cloudflared tunnel process
3. `domain.com` now serves the selected project via Valet

TunnelManager manages:

- Creating/deleting named tunnels
- Writing/updating `config.yml`
- DNS route assignment (`cloudflared tunnel route dns`)
- Start/stop/restart tunnel process
- Switching active project on the single domain

---

## Key Conventions

- All PHP: `declare(strict_types=1)`, `final` classes, constructor property promotion
- No `else` after `return`/`throw`
- Form Requests for all validation
- Eager load to prevent N+1
- Run `vendor/bin/pint --dirty` after every PHP change
- Run `composer stan` after every PHP change (PHPStan level 8)
- Write feature tests for every new endpoint
- React: Zustand for client state, Inertia `useForm` for forms

---

## Build Order Summary

| Phase | Focus | Key Deliverable | Status |
| --- | --- | --- | --- |
| 1 | Foundation | Project CRUD + Dashboard | ⏸️ Pending |
| 2 | Tunnel Control | Start/stop + single-domain switch | ⏸️ Pending |
| 3 | Live Logs | SSE streaming + auto-start + crash alerts | ⏸️ Pending |
| 4 | System Tray | Tray menu per project | ⏸️ Pending |
| **5** | **Valet Manager** | **Full Valet GUI (48 features)** | ✅ **Complete** |
| **5.5** | **MySQL Manager** | **MySQL service management (20 milestones)** | ✅ **Complete** |
| 6 | PHP Manager | PHP versions + extensions + FPM | ⏸️ Pending |
| 7 | Git Manager | Profiles + SSH + repo discovery | ⏸️ Pending |
| 8 | Project Hub | Scan + pin + quick-launch | ⏸️ Pending |
| 9 | Polish | Settings + wizard + installers | ⏸️ Pending |
