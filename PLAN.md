# TunnelManager — Feature Plan

> Add features freely under any section. Use `[ ]` for planned, `[x]` for done, `[-]` for dropped.

---

## Status Legend

| Symbol | Meaning |
|--------|---------|
| `[ ]` | Planned |
| `[~]` | In Progress |
| `[x]` | Done |
| `[-]` | Dropped |

---

## Phase 1 — Foundation

- [x] Codebase cleanup (remove POS template leftovers)
- [x] Migrations: `projects`, `tunnel_sessions`
- [ ] Models & Enums (`Project`, `TunnelSession`, `TunnelStatus`)
- [ ] `CloudflaredService` (start, stop, isRunning, streamLogs)
- [ ] Project CRUD — backend (controller, form requests, routes)
- [ ] Project CRUD — frontend (index, create, edit, delete)
- [ ] Dashboard — project overview with stat cards

---

## Phase 2 — Tunnel Control

- [ ] `TunnelController` — start / stop / status endpoints
- [ ] Watchdog job — detect crashed PIDs, mark as error
- [ ] Status polling — frontend hook (every 5s)
- [ ] Zustand tunnel store — shared client-side status cache

---

## Phase 3 — Live Logs & UX

- [ ] SSE log streaming — backend (`LogController@stream`)
- [ ] Log viewer — terminal-style, auto-scroll, copy, download
- [ ] Persist logs to `tunnel_sessions.log_output`
- [ ] Auto-start tunnels on app launch
- [ ] Crash / start / stop system notifications

---

## Phase 4 — System Tray

- [ ] Tray icon with basic menu (Open, Quit)
- [ ] Dynamic tray menu — per-project start/stop
- [ ] Tray icon state — idle / running / error

---

## Phase 5 — Polish

- [ ] Setup wizard — detect if `cloudflared` is installed
- [ ] App settings page (binary path, notifications, auto-start)
- [ ] Production build config (macOS, Windows, Linux)
- [ ] Auto-update via GitHub Releases

---

## Sidebar

- [ ] Update sidebar nav items
- [ ] Add sidebar collapse / expand toggle
- [ ] Show live tunnel running count badge in sidebar

---

## Projects

- [ ] Project list — sortable, filterable table
- [ ] Project detail page — show active session info
- [ ] Bulk start / stop all projects
- [ ] Import projects from existing `cloudflared` config
- [ ] Export project config as YAML

---

## Tunnels

- [ ] Support multiple tunnels per project
- [ ] Tunnel health check (ping hostname)
- [ ] Reconnect on crash (auto-retry with backoff)
- [ ] Custom cloudflared flags per project
- [ ] Ingress rules editor

---

## Logs

- [ ] Log search / filter
- [ ] Log level color coding (INFO, WARN, ERROR)
- [ ] Save log snapshot to file
- [ ] Log retention settings (auto-clear after X days)

---

## Dashboard

- [ ] Live uptime counter per tunnel
- [ ] Quick start/stop buttons on dashboard cards
- [ ] Recently active projects section
- [ ] Connection status indicator

---

## Notifications

- [ ] Notification history log
- [ ] Notification preferences per project
- [ ] Sound on crash

---

## Settings

- [ ] Custom `cloudflared` binary path
- [ ] Global auto-start toggle
- [ ] Startup with OS option
- [ ] Theme (light / dark / system)
- [ ] Language / locale

---

## Auth

- [ ] Two-factor authentication
- [ ] Session timeout setting
- [ ] Profile avatar upload

---

## Developer / Advanced

- [ ] CLI mode (`artisan tunnel:start {project}`)
- [ ] REST API for external integrations
- [ ] Webhook on tunnel status change
- [ ] cloudflared version manager (download/update binary)

---

## PHP Version Manager

> Manage PHP installations, extensions, and configuration from inside the app.

### Installation
- [ ] List all installed PHP versions (detect from `/usr/bin/php*`, `/usr/sbin/php-fpm*`)
- [ ] Install a new PHP version (e.g. 8.1, 8.2, 8.3, 8.4) via apt/dnf/pacman
- [ ] Uninstall a PHP version (with safety check — block if a site is using it)
- [ ] Show install status and binary path per version

### Extensions
- [ ] List installed extensions per PHP version (`php8.x -m`)
- [ ] Enable / disable extensions (symlink in `conf.d/`)
- [ ] Install a new extension via package manager (`php8.x-{ext}`)
- [ ] Uninstall an extension

### Configuration
- [ ] View `php.ini` for any installed version in a built-in editor
- [ ] Edit `php.ini` key-value pairs (memory_limit, upload_max_filesize, max_execution_time, etc.) via form UI
- [ ] View all active `.ini` files (`php --ini`)
- [ ] Reload PHP-FPM after config changes
- [ ] Per-version `php.ini` diff — show changes from default

### PHP-FPM
- [ ] Start / stop / restart PHP-FPM per version
- [ ] View FPM status (running / stopped)
- [ ] Edit FPM pool config (`www.conf`) — `pm`, `max_children`, `memory_limit`
- [ ] View FPM error log

### CLI
- [ ] Switch default system PHP version
- [ ] Show which PHP version each site/project uses
- [ ] Run artisan/composer commands with a specific PHP version

---

## Valet Linux Plus

> Full GUI management for `genesisweb/valet-linux-plus` (`composer global require genesisweb/valet-linux-plus`).

### Installation & Setup
- [ ] Detect if Valet is installed (check `~/.config/composer/vendor/genesisweb/valet-linux-plus`)
- [ ] Install Valet (`composer global require genesisweb/valet-linux-plus` + `valet install`)
- [ ] Uninstall Valet (`valet uninstall`)
- [ ] Update Valet (`valet update`)
- [ ] Check latest version (`valet is-latest`)
- [ ] Configure TLD / domain (default `.test`) — `valet domain`
- [ ] Configure HTTP / HTTPS port — `valet port`

### Service Management
- [ ] Start all services (`valet start`)
- [ ] Stop all services (`valet stop`)
- [ ] Restart all services (`valet restart`)
- [ ] Start / stop / restart individual services: nginx, php-fpm, dnsmasq, mysql, redis, mailpit
- [ ] View service status per service (running / stopped)

### Site Management — Parking
- [ ] List all parked paths (`valet paths`)
- [ ] Park a directory (`valet park [path]`)
- [ ] Remove a parked directory (`valet forget [path]`)
- [ ] Browse all sites discovered from parked directories

### Site Management — Links
- [ ] List all linked sites with URLs (`valet links`)
- [ ] Link current/selected directory as a named site (`valet link [name]`)
- [ ] Unlink a site (`valet unlink [name]`)
- [ ] Open site in browser (`valet open`)

### Site Management — Proxy
- [ ] List all proxy sites (`valet proxies`)
- [ ] Create a proxy to an external host e.g. Docker/Node (`valet proxy [domain] [host]`)
- [ ] Delete a proxy (`valet unproxy [domain]`)

### SSL / HTTPS
- [ ] Secure a site with TLS certificate (`valet secure [domain]`)
- [ ] Unsecure a site (`valet unsecure [domain]`)
- [ ] View list of secured sites
- [ ] View certificate details (expiry, CA)

### PHP Version — Global & Per-Site
- [ ] Switch global Valet PHP version (`valet use php@X.X`)
- [ ] Isolate a site to a specific PHP version (`valet isolate php@X.X --site=`)
- [ ] Remove isolation from a site (`valet unisolate --site=`)
- [ ] List all isolated sites and their PHP versions (`valet isolated`)
- [ ] Show which PHP binary a site uses (`valet which-php`)
- [ ] Read `.valetphprc` from project root to auto-detect version
- [ ] Run PHP command with site's isolated version (`valet php`)
- [ ] Run Composer with site's isolated version (`valet composer`)

### Database Management (MySQL / MariaDB)
- [ ] List all databases (`valet db:list`)
- [ ] Create a database (`valet db:create [name]`)
- [ ] Drop a database with confirmation (`valet db:drop [name]`)
- [ ] Reset (clear all tables) a database (`valet db:reset [name]`)
- [ ] Import SQL / SQL.gz dump (`valet db:import [name] [file]`)
- [ ] Export database as `.sql.gz` or `.sql` (`valet db:export [name]`)
- [ ] Configure DB user credentials (`valet db:configure`)

### Public Sharing (Ngrok)
- [ ] Set Ngrok auth token (`valet ngrok-auth [token]`)
- [ ] Share current site via Ngrok tunnel (`valet share`)
- [ ] Fetch active Ngrok share URL (`valet fetch-share-url`)

### Email Testing (Mailpit)
- [ ] Show Mailpit status and web UI URL (`http://mails.<domain>`)
- [ ] Open Mailpit UI in browser
- [ ] Start / stop Mailpit service

### Diagnostics & Logs
- [ ] Run Valet diagnose (`valet diagnose`)
- [ ] View Nginx error log
- [ ] View PHP-FPM log per version
- [ ] View Valet log
- [ ] Detect which driver serves a directory (`valet which`)

### IDE Launchers
- [ ] Open site in VS Code (`valet code`)
- [ ] Open site in PHPStorm (`valet ps`)

### Supported Distros
- [ ] APT (Ubuntu / Debian) ← primary target
- [ ] DNF (Fedora / RHEL)
- [ ] Pacman (Arch Linux)

---

## Git Manager

> Install, configure, and manage Git — including multiple profiles and git-based project discovery.

### Installation & Setup
- [ ] Detect if Git is installed (`git --version`)
- [ ] Install Git via system package manager (apt/dnf/pacman)
- [ ] Uninstall Git
- [ ] Show installed Git version and binary path

### Global Configuration
- [ ] View current global git config (`git config --global --list`)
- [ ] Edit global `user.name` and `user.email` via form
- [ ] Set default branch name (`init.defaultBranch`)
- [ ] Set default editor
- [ ] Set line ending behavior (`core.autocrlf`, `core.eol`)
- [ ] Configure pull strategy (`pull.rebase`, `pull.merge`)
- [ ] View / edit raw `~/.gitconfig` in built-in editor

### Multiple Git Profiles
- [ ] Create named profiles (e.g. "Work", "Personal", "Client A")
  - Each profile stores: `user.name`, `user.email`, `signingKey`, SSH key path
- [ ] Switch active global profile (writes to `~/.gitconfig`)
- [ ] Assign a profile to a specific project (writes `user.name` / `user.email` to project's `.git/config`)
- [ ] List all profiles with active indicator
- [ ] Edit / delete profiles
- [ ] Auto-detect profile from remote URL pattern (e.g. `github.com/work-org/*` → Work profile)

### SSH Keys
- [ ] List SSH keys in `~/.ssh/`
- [ ] Generate a new SSH key pair (ed25519 / RSA) with label and passphrase
- [ ] Copy public key to clipboard
- [ ] Associate SSH key with a Git profile
- [ ] Test SSH connection to GitHub / GitLab / Bitbucket

### Git-Based Project Search
- [ ] Scan configured paths for any directory containing a `.git` folder
- [ ] Display results: project name, remote URL, current branch, last commit date
- [ ] Filter/search results by name, remote, or branch
- [ ] Sort by last commit, name, or remote
- [ ] Open project folder in file manager or IDE from results

### Offline Project Installer
- [ ] Clone any git repository by URL (HTTPS or SSH)
- [ ] Clone to a configurable destination path
- [ ] Select branch / tag at clone time
- [ ] Shallow clone option (`--depth=1`) for faster download
- [ ] Support private repos (pick SSH key or enter HTTPS token)
- [ ] Post-clone actions (auto-run `composer install`, `yarn install`, copy `.env.example`)
- [ ] Install from a local path or USB (offline — `git clone /path/to/local/repo`)
- [ ] Bundle a repo for offline transfer (`git bundle create`) and import bundle

### Repository Status Overview
- [ ] For each discovered project show: clean / dirty / ahead / behind
- [ ] Quick `git pull` on any project from the list
- [ ] Quick `git status` summary panel
- [ ] Stash list per project

---

## Server Project Manager

> View, search, pin, and launch all projects on the machine from a single hub.

### Project Discovery
- [ ] Scan configured root directories for projects (detect by: `.git`, `composer.json`, `package.json`, `artisan`)
- [ ] Auto-classify project type: Laravel, NativePHP, Node, Vue, React, Static, etc.
- [ ] Show project metadata: path, type, last modified, git branch, Valet link, PHP version
- [ ] Refresh / re-scan on demand
- [ ] Add custom scan paths in settings
- [ ] Exclude paths from scan (e.g. `vendor/`, `node_modules/`)

### Project List
- [ ] Full project list with sortable columns (name, type, last modified, status)
- [ ] Search by name, path, type, or git remote
- [ ] Filter by project type (Laravel / Node / Static / etc.)
- [ ] Filter by Valet status (linked / parked / none)
- [ ] Filter by tunnel status (running / stopped)
- [ ] Paginate or virtualise list for large numbers of projects

### Pinned Projects
- [ ] Pin any project to the top of the list
- [ ] Pinned projects persist across restarts
- [ ] Reorder pinned projects via drag-and-drop
- [ ] Show pinned projects in sidebar and tray menu

### Shortcuts & Quick Actions
- [ ] One-click: open project in VS Code / PHPStorm / file manager
- [ ] One-click: start / stop Cloudflare tunnel for project
- [ ] One-click: open project URL in browser (via Valet link)
- [ ] One-click: open terminal in project directory (via NativePHP `Shell::open()`)
- [ ] Copy project path to clipboard
- [ ] Copy project URL to clipboard

### Keybindings
- [ ] Global hotkey to open TunnelManager window (configurable, e.g. `Ctrl+Shift+T`)
- [ ] `Ctrl+P` — quick project switcher (fuzzy search all projects)
- [ ] `Ctrl+K` — command palette (run any action by typing)
- [ ] `↑ / ↓` — navigate project list with keyboard
- [ ] `Enter` — open selected project's detail panel
- [ ] `Space` — toggle tunnel start/stop for selected project
- [ ] `Ctrl+C` — copy selected project's URL
- [ ] `Ctrl+O` — open selected project in default editor
- [ ] `P` — pin / unpin selected project
- [ ] `Escape` — close panels / dismiss dialogs
- [ ] All keybindings user-configurable from settings

### Project Detail Panel
- [ ] Slide-in drawer showing full project info
- [ ] Git status (branch, last commit, ahead/behind, dirty files)
- [ ] Valet info (linked name, PHP version, secured/unsecured)
- [ ] Active tunnel session (status, PID, uptime, last log lines)
- [ ] Composer / npm scripts list with run buttons
- [ ] `.env` variable count (no values shown — privacy safe)
- [ ] Quick notes field per project (persisted in app DB)

### Activity & History
- [ ] Recently opened projects (last 10)
- [ ] Recently started tunnels
- [ ] Recently cloned / installed projects

---

## Ideas / Backlog

> Dump new ideas here. Move them to a section above when ready to plan.

-

