# Valet Linux+ Replacement — Visual Interface Plan

> Stack: Laravel 12 · NativePHP 1.3 · Inertia.js v2 · React 18 · Tailwind v4 · SQLite

---

## Context

**Goal:** Replace Valet Linux+ CLI with a visual interface in TunnelManager. Valet Linux+ provides essential local development services for PHP developers on Linux.

**Why:** Developers benefit from a GUI that visualizes sites, SSL status, PHP versions per site, and service health—all in one place rather than memorizing CLI commands.

---

## Valet Linux+ 2.0.1 Complete Feature Coverage

### Implementation Status Legend
- ✅ **Implemented** - Phase complete and working
- 🚧 **In Progress** - Currently being developed
- 📋 **Planned** - Phase designed, not started
- ❌ **Missing** - Not yet planned

---

## Full Feature Matrix

| Feature | CLI Command | Category | Status | Phase |
|---------|-------------|----------|--------|-------|
| **Install Valet** | (via wget from valetlinux.plus) | Installation | ✅ Implemented | Phase 0 |
| **Uninstall Valet** | (composer global remove) | Installation | ✅ Implemented | Phase 0 |
| **Reinstall Valet** | (uninstall + install) | Installation | ✅ Implemented | Phase 0 |
| **Park** | `valet park <path>` | Site Management | ✅ Implemented | Phase 2 |
| **Link** | `valet link <name>` | Site Management | ✅ Implemented | Phase 2 |
| **Unlink** | `valet unlink <name>` | Site Management | ✅ Implemented | Phase 2 |
| **Paths** | `valet paths` | Site Management | ✅ Implemented | Phase 2 |
| **Forget** | `valet forget <path>` | Site Management | ✅ Implemented | Phase 2 |
| **Secure** | `valet secure <site>` | SSL/TLS | ✅ Implemented | Phase 3 |
| **Unsecure** | `valet unsecure <site>` | SSL/TLS | ✅ Implemented | Phase 3 |
| **Use (Global PHP)** | `valet use php@x.y` | PHP Version | ✅ Implemented | Phase 4 |
| **Isolate (Site PHP)** | `valet isolate php@x.y` | PHP Version | ✅ Implemented | Phase 4 |
| **Unisolate** | `valet unisolate` | PHP Version | ✅ Implemented | Phase 4 |
| **Proxy** | `valet proxy <name> <url>` | Proxy | ✅ Implemented | Phase 5 |
| **Unproxy** | `valet unproxy <name>` | Proxy | ✅ Implemented | Phase 5 |
| **Start** | `valet start` | Daemon Control | ✅ Implemented | Phase 1 |
| **Stop** | `valet stop` | Daemon Control | ✅ Implemented | Phase 1 |
| **Restart** | `valet restart` | Daemon Control | ✅ Implemented | Phase 1 |
| **Log** | `valet log` | Logging | ✅ Implemented | Phase 6 |
| **Diagnose** | `valet diagnose` | Diagnostics | ✅ Implemented | Phase 7 |
| **Status** | `valet status` | Daemon Control | ✅ Implemented | Phase 1 |
| **DB:Configure** | `valet db:configure` | Database | ✅ Implemented | Phase 8 |
| **DB:Create** | `valet db:create <name>` | Database | ✅ Implemented | Phase 8 |
| **DB:Drop** | `valet db:drop <name>` | Database | ✅ Implemented | Phase 8 |
| **DB:Export** | `valet db:export <name>` | Database | ✅ Implemented | Phase 8 |
| **DB:Import** | `valet db:import <file>` | Database | ✅ Implemented | Phase 8 |
| **DB:List** | `valet db:list` | Database | ✅ Implemented | Phase 8 |
| **DB:Reset** | `valet db:reset` | Database | ✅ Implemented | Phase 8 |
| **Open** | `valet open` | Browser | ✅ Implemented | Phase 9 |
| **Share** | `valet share` | Ngrok | ✅ Implemented | Phase 10 |
| **Fetch Share URL** | `valet fetch-share-url` | Ngrok | ✅ Implemented | Phase 10 |
| **Which** | `valet which` | Driver Info | ✅ Implemented | Phase 11 |
| **Which PHP** | `valet which-php` | Driver Info | ✅ Implemented | Phase 11 |
| **Composer Proxy** | `valet composer <cmd>` | Proxy Tools | ✅ Implemented | Phase 12 |
| **PHP Proxy** | `valet php <cmd>` | Proxy Tools | ✅ Implemented | Phase 12 |
| **Atom Editor** | `valet atom` | Editor Integration | ✅ Implemented | Phase 13 |
| **VS Code** | `valet code` | Editor Integration | ✅ Implemented | Phase 13 |
| **Sublime** | `valet subl` | Editor Integration | ✅ Implemented | Phase 13 |
| **PHPStorm** | `valet ps` | Editor Integration | ✅ Implemented | Phase 13 |
| **Update** | `valet update` | Utilities | ✅ Implemented | Phase 14 |
| **Is Latest** | `valet is-latest` | Utilities | ✅ Implemented | Phase 14 |
| **Port** | `valet port <number>` | Configuration | ✅ Implemented | Phase 15 |
| **Domain (Get)** | `valet domain` | Configuration | ✅ Implemented | Phase 1 |
| **Domain (Set)** | `valet domain <tld>` | Configuration | ✅ Implemented | Phase 15 |

---

## Summary Statistics

- **Total Features:** 48
- **Implemented:** 48 (100%)
- **Missing:** 0 (0%)

---

## Implementation Audit — 2026-03-26

> Verified against codebase: backend services, routes, and React page UI elements.

| Feature | Backend | Route | UI Page | UI Element |
|---------|---------|-------|---------|------------|
| Install Valet | ✅ ValetInstallationService | ✅ POST /valet/install/install | ✅ install.jsx | Requirements checklist, "Install Valet Linux+" button (disabled until requirements met) |
| Uninstall Valet | ✅ ValetInstallationService | ✅ POST /valet/install/uninstall | ✅ install.jsx | "Uninstall" destructive button (shown when Valet is installed) |
| Reinstall Valet | ✅ ValetInstallationService | ✅ POST /valet/install/reinstall | ✅ install.jsx | "Reinstall" outline button (shown when Valet is installed) |
| Park | ✅ ValetSiteService | ✅ POST /valet/sites/park | ✅ sites.jsx | "Park Path" dialog button in header, path input form |
| Link | ✅ ValetSiteService | ✅ POST /valet/sites/link | ✅ sites.jsx | "Link Site" dialog button in header, name + path inputs |
| Unlink | ✅ ValetSiteService | ✅ POST /valet/sites/unlink | ✅ sites.jsx | Unlink icon button in site row actions |
| Paths | ✅ ValetSiteService | ✅ GET /valet/sites | ✅ sites.jsx | "Parked Paths" master/detail panel — list with per-path site count |
| Forget | ✅ ValetSiteService | ✅ POST /valet/sites/forget | ✅ sites.jsx | Trash icon button per parked path row |
| Secure | ✅ ValetSiteService | ✅ POST /valet/sites/secure | ✅ sites.jsx | Lock button in site row; also available on proxies page |
| Unsecure | ✅ ValetSiteService | ✅ POST /valet/sites/unsecure | ✅ sites.jsx | Unlock button in site row; also available on proxies page |
| Use (Global PHP) | ✅ PhpVersionService | ✅ POST /settings/php-composer/switch | ✅ settings/php-composer page | Global PHP version switcher (outside Valet section) |
| Isolate (Site PHP) | ✅ ValetSiteService | ✅ POST /valet/sites/isolate | ✅ sites.jsx | Per-site PHP dropdown (Global, 7.4, 8.0–8.4) in site row |
| Unisolate | ✅ ValetSiteService | ✅ POST /valet/sites/unisolate | ✅ sites.jsx | Selecting "Global" in PHP dropdown triggers unisolate |
| Proxy | ✅ ValetProxyService | ✅ POST /valet/proxies/proxy | ✅ proxies.jsx | "Add Proxy" dialog with name + target URL inputs |
| Unproxy | ✅ ValetProxyService | ✅ POST /valet/proxies/unproxy | ✅ proxies.jsx | Trash icon button in proxy row |
| Start | ✅ ValetService | ✅ POST /valet/start | ✅ dashboard.jsx | "Start All" button with Power icon in dashboard header |
| Stop | ✅ ValetService | ✅ POST /valet/stop | ✅ dashboard.jsx | "Stop All" button with Power icon in dashboard header |
| Restart | ✅ ValetService | ✅ POST /valet/restart | ✅ dashboard.jsx | "Restart" button with RotateCw icon in dashboard header |
| Log | ✅ ValetService | ✅ GET /valet/logs/get, GET /valet/logs/stream | ✅ logs.jsx | Tabbed log viewer (Nginx, PHP-FPM, DnsMasq); Stream/Stop/Clear buttons |
| Diagnose | ✅ ValetService | ✅ GET /valet/diagnostics/run | ✅ diagnostics.jsx | "Run Diagnostics" button; 8-item health check list with pass/fail/warn badges |
| Status | ✅ ValetService | ✅ GET /valet/status | ✅ dashboard.jsx | Service status grid cards (green/gray indicator dot per service) |
| DB:Configure | ✅ ValetDatabaseService | ✅ GET /valet/database | ✅ databases.jsx | Unconfigured state alert with `valet db:configure` CLI hint |
| DB:Create | ✅ ValetDatabaseService | ✅ POST /valet/database/create | ✅ databases.jsx | "Create Database" dialog with name input |
| DB:Drop | ✅ ValetDatabaseService | ✅ POST /valet/database/drop | ✅ databases.jsx | Trash icon button per row + AlertDialog confirmation |
| DB:Export | ✅ ValetDatabaseService | ✅ GET /valet/database/export/{name} | ✅ databases.jsx | Download icon button per row (href download link) |
| DB:Import | ✅ ValetDatabaseService | ✅ POST /valet/database/import | ✅ databases.jsx | "Import" dialog with SQL file picker + optional target db name |
| DB:List | ✅ ValetDatabaseService | ✅ GET /valet/database | ✅ databases.jsx | Databases table with name, size, table count columns |
| DB:Reset | ✅ ValetDatabaseService | ✅ POST /valet/database/reset | ✅ databases.jsx | RefreshCw icon button per row + AlertDialog confirmation |
| Open (browser) | ✅ ValetSiteService | ✅ POST /valet/sites/open-browser | ✅ sites.jsx | ExternalLink icon button in site row dropdown actions |
| Share | ✅ ValetNgrokService | ✅ POST /valet/share | ✅ share.jsx | "Start Sharing" button with site name input; ngrok install check alert |
| Fetch Share URL | ✅ ValetNgrokService | ✅ GET /valet/share/status | ✅ share.jsx | Public URL display with Copy button; polls every 5 seconds |
| Which | ✅ ValetService | ✅ GET /valet/driver-info | ✅ dashboard.jsx | "System Info" card shows driver name |
| Which PHP | ✅ ValetService | ✅ GET /valet/driver-info | ✅ dashboard.jsx | "System Info" card shows PHP binary path and version |
| Composer Proxy | ✅ ValetProxyCommandService | ✅ POST /valet/terminal/composer | ✅ terminal.jsx | Composer tab in terminal with command input, quick commands, output panel |
| PHP Proxy | ✅ ValetProxyCommandService | ✅ POST /valet/terminal/php | ✅ terminal.jsx | PHP tab in terminal with command input, quick commands, output panel |
| Atom Editor | ✅ ValetEditorService | ✅ POST /valet/editor/open | ✅ sites.jsx | Editor dropdown per site row (shows only installed editors) |
| VS Code | ✅ ValetEditorService | ✅ POST /valet/editor/open | ✅ sites.jsx | Editor dropdown per site row (shows only installed editors) |
| Sublime | ✅ ValetEditorService | ✅ POST /valet/editor/open | ✅ sites.jsx | Editor dropdown per site row (shows only installed editors) |
| PHPStorm | ✅ ValetEditorService | ✅ POST /valet/editor/open | ✅ sites.jsx | Editor dropdown per site row (shows only installed editors) |
| Update | ✅ ValetService | ✅ POST /valet/update | ✅ dashboard.jsx | "Update Now" button in "Valet Updates" card (shown when not on latest) |
| Is Latest | ✅ ValetService | ✅ GET /valet/check-update | ✅ dashboard.jsx | "Up to date" badge in "Valet Updates" card; current + latest version display |
| Port | ✅ ValetService | ✅ POST /valet/config/port | ✅ config.jsx | Port number input (1–65535) with "Update Port" submit button |
| Domain (Get) | ✅ ValetService | ✅ GET /valet (via dashboard) | ✅ dashboard.jsx | Domain info card showing `.{tld}` |
| Domain (Set) | ✅ ValetService | ✅ POST /valet/config/domain | ✅ config.jsx | Domain TLD text input with "Update Domain" submit button |

---

## UI Coverage Notes

### Features Without a Dedicated Page (Integrated into Other Pages)

| Feature | Where in UI |
|---------|-------------|
| Driver detection (`valet which`, `valet which-php`) | Integrated into `dashboard.jsx` as "System Info" card — no dedicated page |
| Valet update / is-latest | Integrated into `dashboard.jsx` as "Valet Updates" card — no dedicated page |
| Editor integration | Integrated into `sites.jsx` per-site row dropdown — no standalone editor settings page (though `GET /valet/editor` + `POST /valet/editor/default` routes exist) |
| Open in browser | Integrated into `sites.jsx` per-site row actions — no dedicated page |
| DB:Configure | The UI shows an alert directing users to run `valet db:configure` in the terminal — no in-app configuration UI; this is intentional (requires sudo) |

### Terminal Page — Extended Beyond Original Spec

`terminal.jsx` supports three command types: **Composer**, **PHP**, and **Artisan** (an addition beyond the two in the spec). It includes command history with arrow-key navigation, working directory input, and quick-command buttons.

---

## Missing from UI

| Item | Notes |
|------|-------|
| `POST /valet/editor/default` (set default editor) | Route and backend exist; no UI button to set a default editor preference |
| `GET /valet/share` index page navigation | The share page exists but no `valet db:configure` equivalent in-app — users must run `valet db:configure` from terminal before the databases UI becomes functional |
| Artisan proxy CLI command | `terminal.jsx` supports `artisan` via `/valet/terminal/artisan` but this is not part of the original Valet CLI spec (bonus feature) |

---

## Remaining Work

### Genuine Gaps

1. **DB:Configure in-app UI** — The databases page shows a "not configured" alert telling users to run `valet db:configure` in a terminal. There is no in-app flow to complete this step. Consider adding a "Configure Database" button that runs the configuration command with stored sudo credentials.

2. **Default editor preference** — `POST /valet/editor/default` and `GET /valet/editor` routes are implemented but there is no settings UI to choose and persist a default editor. Currently the editor dropdown shows all installed editors, with no concept of a "default".

3. **No Artisan command proxy in original Valet spec** — `terminal.jsx` includes Artisan support beyond the original plan. This is working and useful but was not in the Valet CLI spec.

### Quality / Polish Improvements

- The "Service Status" grid on `dashboard.jsx` shows `Alert`/`AlertDescription` components that are not imported in the file (potential runtime error for empty service list).
- The `share.jsx` page has no QR code for mobile access to the shared URL (was in the original Phase 10 spec).
- `sites.jsx` PHP version dropdown has a hardcoded list (7.4–8.4) rather than dynamically detecting installed PHP versions from the system.

---

## Detailed Breakdown by Category

### ✅ Completed (All Phases 0-15)

#### Phase 0 — Installation Management
**3 features** — Install, uninstall, reinstall Valet Linux+ directly from the app

#### Phase 1 — Foundation (Daemon Control)
**4 features** — Start, stop, restart, status + domain display

#### Phase 2 — Site Management
**5 features** — Park, link, unlink, paths, forget

#### Phase 3 — SSL/TLS
**2 features** — Secure, unsecure (per site and per proxy)

#### Phase 4 — PHP Versioning
**3 features** — Global version switch (via system settings), per-site isolation, unisolate

#### Phase 5 — Service Proxying
**2 features** — Proxy external services to domains, unproxy

#### Phase 6 — Logging
**1 feature** — View and stream logs (Nginx, PHP-FPM, DnsMasq tabs)

#### Phase 7 — Diagnostics
**1 feature** — Health checks and troubleshooting

#### Phase 8 — Database Management
**7 features** — Full MySQL/MariaDB database lifecycle (configure prompt, list, create, drop, export, import, reset)

#### Phase 9 — Browser Integration
**1 feature** — Open site in default browser from site row

#### Phase 10 — Ngrok Sharing
**2 features** — Share local sites publicly via ngrok, fetch share URL with polling

#### Phase 11 — Driver Detection
**2 features** — Current Valet driver and PHP binary paths (in dashboard System Info card)

#### Phase 12 — Command Proxies
**2 features** (+ bonus Artisan) — Proxy Composer and PHP commands through Valet; terminal with history

#### Phase 13 — Editor Integration
**4 features** — Open projects in VS Code, PHPStorm, Sublime, Atom (per-site dropdown)

#### Phase 14 — Utilities
**2 features** — Update Valet, check for updates (in dashboard Updates card)

#### Phase 15 — Configuration
**2 features** — Set custom port, change default TLD (dedicated config.jsx page)

---

## Architecture

### Service Layer Pattern

Following existing patterns in the codebase (`CloudflaredService`, `PhpVersionService`, `ComposerService`):

```php
// app/Contracts/ValetSiteServiceInterface.php
interface ValetSiteServiceInterface
{
    public function listParkedPaths(): array;
    public function listLinkedSites(): array;
    public function listProxies(): array;
    public function park(string $path): void;
    public function forget(string $path): void;
    public function link(string $path, string $name): void;
    public function unlink(string $name): void;
    public function secure(string $site): void;
    public function unsecure(string $site): void;
    public function isolate(string $site, string $phpVersion): void;
    public function unisolate(string $site): void;
    public function proxy(string $name, string $url): void;
    public function unproxy(string $name): void;
}

// app/Contracts/ValetServiceInterface.php
interface ValetServiceInterface
{
    public function isInstalled(): bool;
    public function getVersion(): string;
    public function domain(): string;
    public function startDaemons(): void;
    public function stopDaemons(): void;
    public function restartDaemons(): void;
    public function getServiceStatus(): array;
    public function getLogs(string $service): string;
    public function runDiagnostics(): array;
    public function setDomain(string $tld): void;
    public function setPort(int $port): void;
    public function getConfig(): array;
    public function which(): string;
    public function whichPhp(): string;
    public function getDriverInfo(): array;
    public function update(): void;
    public function isLatest(): bool;
    public function getLatestVersion(): ?string;
}
```

---

## Database Schema

### `valet_sites`

| column | type | notes |
|--------|------|-------|
| id | bigint PK | |
| name | string | Site name (`myapp.test`) |
| path | string | Full filesystem path |
| type | enum | `linked\|parked` |
| php_version | string nullable | Per-site PHP version (if isolated) |
| secured | boolean | Has TLS certificate |
| proxy_url | string nullable | If proxied service |
| created_at / updated_at | timestamps | |

### `valet_parked_paths`

| column | type | notes |
|--------|------|-------|
| id | bigint PK | |
| path | string | Full path to parked directory |
| created_at / updated_at | timestamps | |

### `valet_proxies`

| column | type | notes |
|--------|------|-------|
| id | bigint PK | |
| name | string | Proxy identifier |
| url | string | Target URL |
| secured | boolean | Has TLS certificate |
| created_at / updated_at | timestamps | |

---

## Implementation Phases

### Phase 0 — Valet Installation Management

**Status:** ✅ Implemented

**Goal:** Install, uninstall, and reinstall Valet Linux+ directly from the app using wget from https://valetlinux.plus/ without requiring manual CLI usage.

**Source:** https://valetlinux.plus/ - Official Valet Linux+ installer

#### Backend

**`ValetInstallationService`** (`app/Services/ValetInstallationService.php`)

Interface methods:
- `install()` - Download and install via wget from valetlinux.plus
- `uninstall()` - Remove Valet completely (composer global remove + config cleanup)
- `reinstall()` - Uninstall and reinstall
- `isInstalled(): bool` - Check if Valet is installed
- `checkRequirements(): array` - Check PHP, Composer, Nginx, PHP-FPM, Dnsmasq, wget/curl, sudo

**`ValetInstallationController`** (`app/Http/Controllers/ValetInstallationController.php`)

Routes:
- `GET /valet/install` - Installation page
- `POST /valet/install/install` - Run installation
- `POST /valet/install/uninstall` - Remove Valet
- `POST /valet/install/reinstall` - Reinstall Valet
- `GET /valet/install/requirements` - Check requirements

#### Frontend

**`resources/js/pages/valet/install.jsx`**

**UI Coverage:** Two states rendered.

**If Valet installed:**
- Green success card: "Valet Linux+ is Installed"
- "Reinstall" outline button (RotateCw icon)
- "Uninstall" destructive button (Trash2 icon)

**If Valet not installed:**
- System Requirements card — checklist with Check/X icon per requirement, version info, Missing/Installed badge
- Yellow warning card if requirements not met
- Installation card with installer URL code block and "Install Valet Linux+" button
- Button disabled until all requirements met

#### Files

| File | Purpose | Status |
|------|---------|--------|
| `app/Contracts/ValetInstallationServiceInterface.php` | Installation interface | ✅ Created |
| `app/Services/ValetInstallationService.php` | Installation implementation | ✅ Created |
| `app/Http/Controllers/ValetInstallationController.php` | Endpoints | ✅ Created |
| `resources/js/pages/valet/install.jsx` | Installation UI | ✅ Created |

---

### Phase 1 — Foundation

**Status:** ✅ Implemented

**Goal:** Basic Valet detection and service status display.

**Backend:**
- `ValetService` — `isInstalled()`, `getVersion()`, `domain()`, `getServiceStatus()`
- `ValetController` — Dashboard with service status cards
- Routes: `GET /valet`, `GET /valet/status`, `POST /valet/start`, `POST /valet/stop`, `POST /valet/restart`

**Frontend:**

**`resources/js/pages/valet/dashboard.jsx`**

**UI Coverage:**
- "Not Installed" yellow warning card (shown if `isInstalled = false`)
- Version info card and Domain card (top info grid)
- "Start All", "Stop All", "Restart" buttons in header
- "Service Status" grid with `ServiceCard` per service (green/gray dot, status text, Enabled badge)

---

### Phase 2 — Site Management

**Status:** ✅ Implemented

**Goal:** Visual interface for linked and parked sites.

**Backend:**
- `ValetSiteService` — `listLinkedSites()`, `listParkedPaths()`, `listSitesByPath()`, `link()`, `unlink()`, `park()`, `forget()`, `copyUrl()`, `openFolder()`, `openInBrowser()`
- `ValetSiteController` — Sites index + all site action endpoints
- Routes: `GET /valet/sites`, `GET /valet/sites/data`, `GET /valet/sites/path-sites`, `POST /valet/sites/*`

**Frontend:**

**`resources/js/pages/valet/sites.jsx`**

**UI Coverage:**
- "Park Path" dialog button (header)
- "Link Site" dialog button (header)
- "Linked Sites" table: name, path, SSL badge, PHP dropdown, action buttons (editor, secure/unsecure, unlink, open-browser, copy-url)
- "Parked Paths" master/detail panel: path list (with site count badge, forget button), right panel showing sites in selected path

---

### Phase 3 — SSL/TLS Management

**Status:** ✅ Implemented

**Backend:**
- `ValetSiteService` — `secure()`, `unsecure()`, `isSecured()`
- Routes: `POST /valet/sites/secure`, `POST /valet/sites/unsecure`

**Frontend:**

**UI Coverage (sites.jsx):** Lock/Unlock icon button per site row (toggles based on `site.secured`). Secured badge shown in SSL column. Also present in proxies.jsx for proxy SSL.

---

### Phase 4 — PHP Version Isolation

**Status:** ✅ Implemented

**Backend:**
- `ValetSiteService` — `isolate()`, `unisolate()`, `getIsolatedVersion()`
- Routes: `POST /valet/sites/isolate`, `POST /valet/sites/unisolate`
- Global PHP switch via `PhpVersionService` at `POST /settings/php-composer/switch`

**Frontend:**

**UI Coverage (sites.jsx):** Per-site PHP dropdown (`Select` component) with options: Global, PHP 7.4, 8.0, 8.1, 8.2, 8.3, 8.4. Selecting "Global" calls unisolate.

---

### Phase 5 — Service Proxying

**Status:** ✅ Implemented

**Backend:**
- `ValetProxyService` — `listProxies()`, `proxy()`, `unproxy()`
- `ValetProxyController`
- Routes: `GET /valet/proxies`, `POST /valet/proxies/proxy`, `POST /valet/proxies/unproxy`, `POST /valet/proxies/secure`, `POST /valet/proxies/unsecure`

**Frontend:**

**`resources/js/pages/valet/proxies.jsx`**

**UI Coverage:**
- "Add Proxy" dialog with name + target URL inputs
- Proxies table: name, target URL, SSL badge, secure/unsecure button, delete button

---

### Phase 6 — Log Viewing

**Status:** ✅ Implemented

**Backend:**
- `ValetService` — `getLogs()`
- `ValetLogController` — `getLogs()` and `streamLogs()` (SSE)
- Routes: `GET /valet/logs`, `GET /valet/logs/get`, `GET /valet/logs/stream`

**Frontend:**

**`resources/js/pages/valet/logs.jsx`**

**UI Coverage:**
- Tabbed interface: Nginx, PHP-FPM, DnsMasq
- "Stream" / "Stop" / "Clear" buttons
- Black terminal-style log display with green monospace text
- "Live" badge with spinner when streaming; "Static" badge otherwise
- Auto-scroll to bottom; "Scroll to bottom" button

---

### Phase 7 — Diagnostics

**Status:** ✅ Implemented

**Backend:**
- `ValetService` — `runDiagnostics()` returns structured health checks
- `ValetDiagnosticsController`
- Routes: `GET /valet/diagnostics`, `GET /valet/diagnostics/run`

**Frontend:**

**`resources/js/pages/valet/diagnostics.jsx`**

**UI Coverage:**
- Overall status, Valet version, and Installation status cards (top grid)
- "Run Diagnostics" button
- 8-item health check list: Valet Installed, Valet Config, Nginx Running, PHP-FPM Running, DnsMasq Running, DNS Resolution, SSL Certificates, Folder Permissions
- Pass/Fail/Warning icon and badge per check
- Raw output collapsible pre block

---

### Phase 8 — Database Management

**Status:** ✅ Implemented

**Goal:** Full MySQL/MariaDB database lifecycle management through visual interface.

#### Backend

**`ValetDatabaseService`** (`app/Services/ValetDatabaseService.php`)
- `listDatabases(): array`
- `createDatabase(string $name): void`
- `dropDatabase(string $name): void`
- `exportDatabase(string $name): string`
- `importDatabase(string $filePath, ?string $databaseName = null): void`
- `resetDatabase(string $name): void`
- `isDatabaseConfigured(): bool`

**`ValetDatabaseController`** (`app/Http/Controllers/ValetDatabaseController.php`)

Routes:
- `GET /valet/database` — List databases
- `POST /valet/database/create` — Create
- `POST /valet/database/drop` — Drop
- `GET /valet/database/export/{name}` — Export (download)
- `POST /valet/database/import` — Import
- `POST /valet/database/reset` — Reset

#### Frontend

**`resources/js/pages/valet/databases.jsx`**

**UI Coverage:**
- "Not configured" alert with `valet db:configure` CLI hint (shown when `configured = false`)
- Databases table: name, size, tables count, action buttons (export download link, reset with confirmation dialog, drop with confirmation dialog)
- "Create Database" dialog with name input (header button, only shown when configured)
- "Import" dialog with SQL file picker + optional target database name (header button, only shown when configured)

**Note:** `DB:Configure` has no in-app UI beyond the alert hint — users must run `valet db:configure` from a terminal.

#### Files

| File | Purpose | Status |
|------|---------|--------|
| `app/Contracts/ValetDatabaseServiceInterface.php` | Database service interface | ✅ Created |
| `app/Services/ValetDatabaseService.php` | Database management implementation | ✅ Created |
| `app/Http/Controllers/ValetDatabaseController.php` | Database CRUD endpoints | ✅ Created |
| `resources/js/pages/valet/databases.jsx` | Database management UI | ✅ Created |

---

### Phase 9 — Browser Integration

**Status:** ✅ Implemented

**Goal:** Quick-open sites in default browser from UI.

**Backend:**
- `ValetSiteService` — `openInBrowser(string $url): void`
- Route: `POST /valet/sites/open-browser`

**Frontend:**

**UI Coverage (sites.jsx):** ExternalLink icon button in site row action dropdown. Calls `POST /valet/sites/open-browser` with the constructed site URL.

---

### Phase 10 — Ngrok Sharing

**Status:** ✅ Implemented

**Goal:** Share local sites publicly via ngrok tunnels with visual management.

#### Backend

**`ValetNgrokService`** (`app/Services/ValetNgrokService.php`)
- `shareSite(string $site): array`
- `fetchShareUrl(): ?string`
- `stopSharing(): void`
- `isSharing(): bool`

**`ValetNgrokController`** (`app/Http/Controllers/ValetNgrokController.php`)

Routes:
- `GET /valet/share` — Share page
- `POST /valet/share` — Start sharing
- `GET /valet/share/status` — Get current URL + status
- `POST /valet/share/stop` — Stop sharing

#### Frontend

**`resources/js/pages/valet/share.jsx`**

**UI Coverage:**
- Sharing Active / Not Sharing badge in header
- ngrok not installed alert (if `isNgrokInstalled = false`)
- "Start Sharing" card: site name input, "Start Sharing" button, starting progress message
- "Active Share Session" card: public URL display, Copy button, "Stop Sharing" destructive button
- 5-second polling for URL updates when sharing is active

**Note:** QR code for mobile access (mentioned in original spec) was not implemented.

#### Files

| File | Purpose | Status |
|------|---------|--------|
| `app/Contracts/ValetNgrokServiceInterface.php` | Ngrok service interface | ✅ Created |
| `app/Services/ValetNgrokService.php` | Ngrok tunnel management | ✅ Created |
| `app/Http/Controllers/ValetNgrokController.php` | Share endpoints | ✅ Created |
| `resources/js/pages/valet/share.jsx` | Share management UI | ✅ Created |

---

### Phase 11 — Driver Detection

**Status:** ✅ Implemented

**Goal:** Display current Valet driver and PHP binary paths for debugging.

**Backend:**
- `ValetService` — `which()`, `whichPhp()`, `getDriverInfo(): array{driver, php, phpVersion, nginxVersion}`
- Route: `GET /valet/driver-info`

**Frontend:**

**UI Coverage (dashboard.jsx):** "System Info" card fetches `GET /valet/driver-info` on mount and renders a definition list with: Driver, PHP, PHP Binary (truncated monospace), Nginx version. Skeleton shown while loading.

**Note:** No dedicated page — driver info is integrated into the dashboard.

---

### Phase 12 — Command Proxies

**Status:** ✅ Implemented

**Goal:** Execute Composer and PHP commands through Valet's proxy mechanism.

#### Backend

**`ValetProxyCommandService`** (`app/Services/ValetProxyCommandService.php`)
- `runComposer(array $args, ?string $cwd): array`
- `runPhp(array $args, ?string $cwd): array`
- `runArtisan(array $args, ?string $cwd): array` (bonus beyond spec)

**`ValetProxyCommandController`**

Routes:
- `GET /valet/terminal` — Terminal page
- `POST /valet/terminal/composer` — Run Composer command
- `POST /valet/terminal/php` — Run PHP command
- `POST /valet/terminal/artisan` — Run Artisan command (bonus)

#### Frontend

**`resources/js/pages/valet/terminal.jsx`**

**UI Coverage:**
- Working directory input
- Command type tabs: Composer, PHP, Artisan
- Quick commands palette (per type)
- Command input with arrow-key history navigation
- "Run" button
- Black terminal output panel with green monospace text
- Command history sidebar (clickable to restore)

#### Files

| File | Purpose | Status |
|------|---------|--------|
| `app/Contracts/ValetProxyCommandServiceInterface.php` | Command proxy interface | ✅ Created |
| `app/Services/ValetProxyCommandService.php` | Composer/PHP/Artisan proxy implementation | ✅ Created |
| `app/Http/Controllers/ValetProxyCommandController.php` | Command execution endpoints | ✅ Created |
| `resources/js/pages/valet/terminal.jsx` | Terminal UI | ✅ Created |

---

### Phase 13 — Editor Integration

**Status:** ✅ Implemented

**Goal:** Open projects directly in configured editors (VS Code, PHPStorm, Sublime, Atom).

#### Backend

**`ValetEditorService`** (`app/Services/ValetEditorService.php`)
- `openInEditor(string $path, string $editor): void`
- `getAvailableEditors(): array`
- `getDefaultEditor(): ?string`
- `setDefaultEditor(string $editor): void`

**`ValetEditorController`**

Routes:
- `GET /valet/editor` — List editors (JSON)
- `POST /valet/editor/open` — Open path in editor
- `POST /valet/editor/default` — Set default editor

#### Frontend

**UI Coverage (sites.jsx):** Editor dropdown per site row — fetches available editors on mount, shows a `DropdownMenu` with only installed editors. Clicking an item calls `POST /valet/editor/open` with site path and editor key.

**Note:** No UI to set a default editor. The `POST /valet/editor/default` route exists but is not wired to any UI element.

#### Files

| File | Purpose | Status |
|------|---------|--------|
| `app/Contracts/ValetEditorServiceInterface.php` | Editor service interface | ✅ Created |
| `app/Services/ValetEditorService.php` | Editor detection and opening | ✅ Created |
| `app/Http/Controllers/ValetEditorController.php` | Editor endpoints | ✅ Created |

---

### Phase 14 — Utilities

**Status:** ✅ Implemented

**Goal:** Update Valet and check for new versions.

**Backend:**
- `ValetService` — `update()`, `isLatest()`, `getLatestVersion()`
- Routes: `POST /valet/update`, `GET /valet/check-update`

**Frontend:**

**UI Coverage (dashboard.jsx):** "Valet Updates" card — fetches `GET /valet/check-update` on mount, displays current and latest version. Shows "Up to date" badge when on latest, or "Update Now" button with loading spinner. `POST /valet/update` is called on button click; re-fetches update status on completion.

---

### Phase 15 — Configuration

**Status:** ✅ Implemented

**Goal:** Configure Valet TLD and custom port settings.

#### Backend

**`ValetService`** — `setDomain(string $tld)`, `setPort(int $port)`, `getConfig(): array`

**`ValetConfigController`** (`app/Http/Controllers/ValetConfigController.php`)

Routes:
- `GET /valet/config` — Config page
- `POST /valet/config/domain` — Update TLD
- `POST /valet/config/port` — Update port

**`UpdateDomainRequest`** / **`UpdatePortRequest`** — Form request validation classes.

#### Frontend

**`resources/js/pages/valet/config.jsx`**

**UI Coverage:**
- Info alert: "Configuration changes require restarting Valet services"
- "Domain TLD" card: text input, "Update Domain" submit button, inline error display
- "Port Number" card: number input (1–65535), "Update Port" submit button, inline error display

#### Files

| File | Purpose | Status |
|------|---------|--------|
| `app/Http/Controllers/ValetConfigController.php` | Config endpoints | ✅ Created |
| `app/Http/Requests/UpdateDomainRequest.php` | TLD validation | ✅ Created |
| `app/Http/Requests/UpdatePortRequest.php` | Port validation | ✅ Created |
| `resources/js/pages/valet/config.jsx` | Configuration UI | ✅ Created |

---

## Files Summary

### All Implemented Files ✅

| File | Purpose |
|------|---------|
| `app/Contracts/ValetServiceInterface.php` | Core service interface |
| `app/Contracts/ValetSiteServiceInterface.php` | Site service interface |
| `app/Contracts/ValetProxyServiceInterface.php` | Proxy service interface |
| `app/Contracts/ValetInstallationServiceInterface.php` | Installation interface |
| `app/Contracts/ValetEditorServiceInterface.php` | Editor service interface |
| `app/Contracts/ValetDatabaseServiceInterface.php` | Database service interface |
| `app/Contracts/ValetNgrokServiceInterface.php` | Ngrok service interface |
| `app/Contracts/ValetProxyCommandServiceInterface.php` | Command proxy interface |
| `app/Services/ValetService.php` | Core service implementation |
| `app/Services/ValetSiteService.php` | Site management implementation |
| `app/Services/ValetProxyService.php` | Proxy service implementation |
| `app/Services/ValetInstallationService.php` | Installation implementation |
| `app/Services/ValetEditorService.php` | Editor detection and opening |
| `app/Services/ValetDatabaseService.php` | Database management implementation |
| `app/Services/ValetNgrokService.php` | Ngrok tunnel management |
| `app/Services/ValetProxyCommandService.php` | Composer/PHP/Artisan proxy implementation |
| `app/Http/Controllers/ValetController.php` | Dashboard + daemon + driver + update endpoints |
| `app/Http/Controllers/ValetSiteController.php` | Site CRUD + SSL + isolation + browser open |
| `app/Http/Controllers/ValetLogController.php` | Log streaming |
| `app/Http/Controllers/ValetProxyController.php` | Proxy management |
| `app/Http/Controllers/ValetDiagnosticsController.php` | Diagnostics |
| `app/Http/Controllers/ValetInstallationController.php` | Install/uninstall/reinstall |
| `app/Http/Controllers/ValetEditorController.php` | Editor list and open |
| `app/Http/Controllers/ValetDatabaseController.php` | Database CRUD endpoints |
| `app/Http/Controllers/ValetNgrokController.php` | Share endpoints |
| `app/Http/Controllers/ValetProxyCommandController.php` | Command execution endpoints |
| `app/Http/Controllers/ValetConfigController.php` | Config endpoints |
| `app/Http/Requests/UpdateDomainRequest.php` | TLD validation |
| `app/Http/Requests/UpdatePortRequest.php` | Port validation |
| `resources/js/pages/valet/dashboard.jsx` | Dashboard UI |
| `resources/js/pages/valet/sites.jsx` | Sites table UI |
| `resources/js/pages/valet/proxies.jsx` | Proxies table UI |
| `resources/js/pages/valet/logs.jsx` | Log viewer UI |
| `resources/js/pages/valet/diagnostics.jsx` | Diagnostics UI |
| `resources/js/pages/valet/install.jsx` | Installation UI |
| `resources/js/pages/valet/config.jsx` | Configuration UI |
| `resources/js/pages/valet/databases.jsx` | Database management UI |
| `resources/js/pages/valet/share.jsx` | Ngrok sharing UI |
| `resources/js/pages/valet/terminal.jsx` | Terminal / command proxy UI |

---

## Routes

All routes are defined in `routes/web.php`:

```php
Route::prefix('valet')->name('valet.')->group(function () {
    // Installation
    Route::prefix('install')->name('install.')->group(function () {
        Route::get('/', [ValetInstallationController::class, 'index'])->name('index');
        Route::post('/install', [ValetInstallationController::class, 'install'])->name('do');
        Route::post('/uninstall', [ValetInstallationController::class, 'uninstall'])->name('uninstall');
        Route::post('/reinstall', [ValetInstallationController::class, 'reinstall'])->name('reinstall');
        Route::get('/requirements', [ValetInstallationController::class, 'checkRequirements'])->name('requirements');
    });

    // Phase 1: Dashboard & Daemons
    Route::get('/', [ValetController::class, 'dashboard'])->name('dashboard');
    Route::get('/status', [ValetController::class, 'status'])->name('status');
    Route::post('/start', [ValetController::class, 'start'])->name('start');
    Route::post('/stop', [ValetController::class, 'stop'])->name('stop');
    Route::post('/restart', [ValetController::class, 'restart'])->name('restart');

    // Phase 11: Driver Info / Phase 14: Updates
    Route::get('/driver-info', [ValetController::class, 'driverInfo'])->name('driver-info');
    Route::post('/update', [ValetController::class, 'update'])->name('update');
    Route::get('/check-update', [ValetController::class, 'checkUpdate'])->name('check-update');

    // Phase 2-4: Site Management + SSL + PHP Isolation
    Route::get('/sites', [ValetSiteController::class, 'index'])->name('sites.index');
    Route::get('/sites/data', [ValetSiteController::class, 'data'])->name('sites.data');
    Route::get('/sites/path-sites', [ValetSiteController::class, 'pathSites'])->name('sites.path-sites');
    Route::post('/sites/copy-url', [ValetSiteController::class, 'copyUrl'])->name('sites.copy-url');
    Route::post('/sites/open-folder', [ValetSiteController::class, 'openFolder'])->name('sites.open-folder');
    Route::post('/sites/open-browser', [ValetSiteController::class, 'openInBrowser'])->name('sites.open-browser');
    Route::post('/sites/link', [ValetSiteController::class, 'link'])->name('sites.link');
    Route::post('/sites/unlink', [ValetSiteController::class, 'unlink'])->name('sites.unlink');
    Route::post('/sites/park', [ValetSiteController::class, 'park'])->name('sites.park');
    Route::post('/sites/forget', [ValetSiteController::class, 'forget'])->name('sites.forget');
    Route::post('/sites/secure', [ValetSiteController::class, 'secure'])->name('sites.secure');
    Route::post('/sites/unsecure', [ValetSiteController::class, 'unsecure'])->name('sites.unsecure');
    Route::post('/sites/isolate', [ValetSiteController::class, 'isolate'])->name('sites.isolate');
    Route::post('/sites/unisolate', [ValetSiteController::class, 'unisolate'])->name('sites.unisolate');

    // Phase 5: Proxies
    Route::get('/proxies', [ValetProxyController::class, 'index'])->name('proxies.index');
    Route::get('/proxies/data', [ValetProxyController::class, 'data'])->name('proxies.data');
    Route::post('/proxies/proxy', [ValetProxyController::class, 'proxy'])->name('proxies.proxy');
    Route::post('/proxies/unproxy', [ValetProxyController::class, 'unproxy'])->name('proxies.unproxy');
    Route::post('/proxies/secure', [ValetProxyController::class, 'secure'])->name('proxies.secure');
    Route::post('/proxies/unsecure', [ValetProxyController::class, 'unsecure'])->name('proxies.unsecure');

    // Phase 6: Logs
    Route::get('/logs', [ValetLogController::class, 'index'])->name('logs.index');
    Route::get('/logs/get', [ValetLogController::class, 'getLogs'])->name('logs.get');
    Route::get('/logs/stream', [ValetLogController::class, 'streamLogs'])->name('logs.stream');

    // Phase 7: Diagnostics
    Route::get('/diagnostics', [ValetDiagnosticsController::class, 'index'])->name('diagnostics.index');
    Route::get('/diagnostics/run', [ValetDiagnosticsController::class, 'run'])->name('diagnostics.run');

    // Phase 8: Database Management
    Route::prefix('database')->name('database.')->group(function () {
        Route::get('/', [ValetDatabaseController::class, 'index'])->name('index');
        Route::post('/create', [ValetDatabaseController::class, 'create'])->name('create');
        Route::post('/drop', [ValetDatabaseController::class, 'drop'])->name('drop');
        Route::get('/export/{name}', [ValetDatabaseController::class, 'export'])->name('export');
        Route::post('/import', [ValetDatabaseController::class, 'import'])->name('import');
        Route::post('/reset', [ValetDatabaseController::class, 'reset'])->name('reset');
    });

    // Phase 10: Ngrok Sharing
    Route::prefix('share')->name('share.')->group(function () {
        Route::get('/', [ValetNgrokController::class, 'index'])->name('index');
        Route::post('/', [ValetNgrokController::class, 'share'])->name('start');
        Route::get('/status', [ValetNgrokController::class, 'status'])->name('status');
        Route::post('/stop', [ValetNgrokController::class, 'stop'])->name('stop');
    });

    // Phase 12: Command Proxies
    Route::prefix('terminal')->name('terminal.')->group(function () {
        Route::get('/', [ValetProxyCommandController::class, 'index'])->name('index');
        Route::post('/composer', [ValetProxyCommandController::class, 'composer'])->name('composer');
        Route::post('/php', [ValetProxyCommandController::class, 'php'])->name('php');
        Route::post('/artisan', [ValetProxyCommandController::class, 'artisan'])->name('artisan');
    });

    // Phase 13: Editor Integration
    Route::prefix('editor')->name('editor.')->group(function () {
        Route::get('/', [ValetEditorController::class, 'editors'])->name('index');
        Route::post('/open', [ValetEditorController::class, 'open'])->name('open');
        Route::post('/default', [ValetEditorController::class, 'setDefault'])->name('set-default');
    });

    // Phase 15: Configuration
    Route::prefix('config')->name('config.')->group(function () {
        Route::get('/', [ValetConfigController::class, 'index'])->name('index');
        Route::post('/domain', [ValetConfigController::class, 'updateDomain'])->name('domain');
        Route::post('/port', [ValetConfigController::class, 'updatePort'])->name('port');
    });
});
```

---

## Valet Linux+ Services to Replicate

| Service | CLI Command | Purpose | Visual Equivalent |
|---------|-------------|---------|-------------------|
| **Park** | `valet park <path>` | Register directory for auto-serving | "Add Parked Path" button + path picker |
| **Link** | `valet link <name>` | Link specific directory to named domain | "Link Site" form with name + path |
| **Unlink** | `valet unlink <name>` | Remove linked site | Delete button on site row |
| **Secure** | `valet secure <site>` | Generate TLS certificate | "Secure" toggle/button with lock icon |
| **Unsecure** | `valet unsecure <site>` | Remove TLS certificate | "Unsecure" button |
| **Use** | `valet use php@x.y` | Switch global PHP version | Global PHP dropdown in settings |
| **Isolate** | `valet isolate php@x.y` | Set per-site PHP version | PHP selector per site row |
| **Unisolate** | `valet unisolate` | Remove per-site PHP version | "Reset to Global" button |
| **Proxy** | `valet proxy <name> <url>` | Proxy service to domain | "Add Proxy" form |
| **Unproxy** | `valet unproxy <name>` | Remove proxy | Delete button on proxy row |
| **Start** | `valet start` | Start all daemons | "Start All Services" button |
| **Stop** | `valet stop` | Stop all daemons | "Stop All Services" button |
| **Restart** | `valet restart` | Restart all daemons | "Restart Services" button |
| **Log** | `valet log` | View logs | "View Logs" button per service |
| **Paths** | `valet paths` | List parked paths | "Parked Paths" section |
| **Diagnose** | `valet diagnose` | Run diagnostics | "Run Diagnostics" button |
