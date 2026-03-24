# TunnelManager

A cross-platform desktop application for managing Cloudflare Tunnels across multiple local development projects — built with **NativePHP**, **Laravel**, **React**, and **Inertia.js**.

No terminal. No random URLs. One click to share any local project with a persistent, static domain.

---

## What It Does

- Manage all your local projects and their Cloudflare tunnel configurations in one place
- Start and stop tunnels with a single click
- Persistent domains — configure once, use forever (no more updating URLs every session)
- Run multiple tunnels simultaneously
- System tray access for quick start/stop without opening the full UI
- Live tunnel logs and status
- Cross-platform: macOS, Windows, Linux

---

## Tech Stack

| Layer | Technology |
|---|---|
| Desktop shell | NativePHP (Electron) |
| Backend | Laravel 12 |
| Frontend | React 18 + Inertia.js v2 |
| Styling | Tailwind CSS v4 |
| Database | SQLite (embedded, no setup) |
| Process management | Symfony Process (runs `cloudflared`) |
| State management | Zustand |

---

## Prerequisites

- PHP 8.2+
- Composer
- Node.js 20+ + npm/yarn
- `cloudflared` CLI installed and authenticated (`cloudflared tunnel login`)
- A domain managed by Cloudflare (free plan works)

---

## Installation

```bash
git clone https://github.com/your-username/tunnel-manager.git
cd tunnel-manager
composer install
yarn install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan native:serve   # launches the desktop app in dev mode
```

---

## Building for Production

```bash
php artisan native:build   # outputs platform-specific installer
```

---

## Project Structure

```
app/
├── Models/
│   ├── Project.php              # Project name, local port, hostname, tunnel name
│   └── TunnelSession.php        # Active tunnel sessions (PID, status, started_at)
├── Services/
│   └── CloudflaredService.php   # Wraps Symfony Process for cloudflared commands
├── Http/Controllers/
│   ├── ProjectController.php    # CRUD for projects
│   └── TunnelController.php     # Start / stop / status tunnel operations
├── Jobs/
│   └── MonitorTunnelJob.php     # Watches tunnel process health, updates status
├── Events/
│   └── TunnelStatusChanged.php  # Broadcasts status updates to UI
resources/
├── js/
│   ├── Pages/
│   │   ├── Dashboard.jsx        # All projects + live tunnel status
│   │   ├── Projects/
│   │   │   ├── Create.jsx
│   │   │   └── Edit.jsx
│   │   └── Logs.jsx             # Live tunnel log viewer
│   ├── Components/
│   │   ├── ProjectCard.jsx      # Individual project with start/stop button
│   │   ├── StatusBadge.jsx      # Running / Stopped / Error indicator
│   │   └── TunnelLog.jsx        # Scrollable log output
│   └── DataStores/
│       └── TunnelStore.js       # Zustand store for tunnel state
database/
├── migrations/
│   ├── create_projects_table.php
│   └── create_tunnel_sessions_table.php
└── seeders/
    └── DatabaseSeeder.php
```

---

## Core Features — Implementation Plan

### Phase 1 — Foundation
- [ ] Laravel + NativePHP scaffold
- [ ] SQLite migrations: `projects`, `tunnel_sessions`
- [ ] `CloudflaredService` — detect `cloudflared` binary, run named tunnel
- [ ] Basic CRUD for projects (name, port, hostname, tunnel name)
- [ ] Dashboard page with project list

### Phase 2 — Tunnel Control
- [ ] Start tunnel: spawn `cloudflared tunnel run {name}`, store PID
- [ ] Stop tunnel: kill process by PID
- [ ] Status polling: check if PID is alive, update `tunnel_sessions`
- [ ] UI: real-time status badge per project (Running / Stopped / Error)

### Phase 3 — Live Logs & UX
- [ ] Capture cloudflared stdout/stderr, stream to UI
- [ ] Copy tunnel URL to clipboard (NativePHP Clipboard API)
- [ ] Auto-start selected tunnels on app launch
- [ ] Notifications: alert when tunnel goes down unexpectedly

### Phase 4 — System Tray
- [ ] Tray icon with right-click menu listing all projects
- [ ] Start/stop any tunnel directly from tray
- [ ] Status indicator in tray icon (green = at least one tunnel running)

### Phase 5 — Polish & Distribution
- [ ] App settings: default browser open on tunnel start, startup behavior
- [ ] `cloudflared` setup wizard: detect if not installed, guide through auth
- [ ] Build installers: `.dmg` (Mac), `.exe` (Windows), `.AppImage` (Linux)
- [ ] Auto-update mechanism

---

## Database Schema

### projects
| Column | Type | Description |
|---|---|---|
| id | bigint | Primary key |
| name | string | Human-readable project name |
| local_port | integer | Port your local app runs on |
| hostname | string | Full domain (e.g. `dev.yourdomain.com`) |
| tunnel_name | string | cloudflared named tunnel identifier |
| auto_start | boolean | Start on app launch |
| created_at / updated_at | timestamp | |

### tunnel_sessions
| Column | Type | Description |
|---|---|---|
| id | bigint | Primary key |
| project_id | foreignId | Belongs to project |
| pid | integer | OS process ID of cloudflared |
| status | enum | `running`, `stopped`, `error` |
| started_at | timestamp | |
| stopped_at | timestamp | nullable |
| log_output | text | Captured stdout/stderr |

---

## CloudflaredService — Key Methods

```php
// Check if cloudflared is installed
public function isInstalled(): bool

// List all named tunnels from cloudflared
public function listTunnels(): array

// Start a named tunnel, return PID
public function start(string $tunnelName): int

// Stop a running tunnel by PID
public function stop(int $pid): void

// Check if a PID is still alive
public function isRunning(int $pid): bool

// Stream tunnel logs (generator)
public function streamLogs(int $pid): \Generator
```

---

## Environment Variables

```env
APP_NAME=TunnelManager
APP_ENV=production
APP_KEY=
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/database.sqlite
NATIVEPHP_APP_ID=com.yourname.tunnelmanager
NATIVEPHP_APP_VERSION=1.0.0
```

---

## Contributing

1. Fork the repository
2. Create a feature branch: `git checkout -b feature/your-feature`
3. Commit changes: `git commit -m 'feat: your feature'`
4. Push: `git push origin feature/your-feature`
5. Open a pull request

---

## License

MIT
