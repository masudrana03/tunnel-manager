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
| **Install Valet** | (via wget from valetlinux.plus) | Installation | ❌ Missing | Phase 0 |
| **Uninstall Valet** | (composer global remove) | Installation | ❌ Missing | Phase 0 |
| **Reinstall Valet** | (uninstall + install) | Installation | ❌ Missing | Phase 0 |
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
| **DB:Configure** | `valet db:configure` | Database | ❌ Missing | Phase 8 |
| **DB:Create** | `valet db:create <name>` | Database | ❌ Missing | Phase 8 |
| **DB:Drop** | `valet db:drop <name>` | Database | ❌ Missing | Phase 8 |
| **DB:Export** | `valet db:export <name>` | Database | ❌ Missing | Phase 8 |
| **DB:Import** | `valet db:import <file>` | Database | ❌ Missing | Phase 8 |
| **DB:List** | `valet db:list` | Database | ❌ Missing | Phase 8 |
| **DB:Reset** | `valet db:reset` | Database | ❌ Missing | Phase 8 |
| **Open** | `valet open` | Browser | ❌ Missing | Phase 9 |
| **Share** | `valet share` | Ngrok | ❌ Missing | Phase 10 |
| **Fetch Share URL** | `valet fetch-share-url` | Ngrok | ❌ Missing | Phase 10 |
| **Which** | `valet which` | Driver Info | ❌ Missing | Phase 11 |
| **Which PHP** | `valet which-php` | Driver Info | ❌ Missing | Phase 11 |
| **Composer Proxy** | `valet composer <cmd>` | Proxy Tools | ❌ Missing | Phase 12 |
| **PHP Proxy** | `valet php <cmd>` | Proxy Tools | ❌ Missing | Phase 12 |
| **Atom Editor** | `valet atom` | Editor Integration | ❌ Missing | Phase 13 |
| **VS Code** | `valet code` | Editor Integration | ❌ Missing | Phase 13 |
| **Sublime** | `valet subl` | Editor Integration | ❌ Missing | Phase 13 |
| **PHPStorm** | `valet ps` | Editor Integration | ❌ Missing | Phase 13 |
| **Update** | `valet update` | Utilities | ❌ Missing | Phase 14 |
| **Is Latest** | `valet is-latest` | Utilities | ❌ Missing | Phase 14 |
| **Port** | `valet port <number>` | Configuration | ❌ Missing | Phase 15 |
| **Domain (Get)** | `valet domain` | Configuration | ✅ Implemented | Phase 1 |
| **Domain (Set)** | `valet domain <tld>` | Configuration | ❌ Missing | Phase 15 |

---

## Summary Statistics

- **Total Features:** 48
- **Implemented:** 18 (38%)
- **Missing:** 30 (62%)

---

## Detailed Breakdown by Category

### ✅ Completed (Phases 1-7)

### ❌ Missing Features (Phases 0, 8-15)

#### Phase 0 — Installation Management (CRITICAL)
**3 features** - Install, uninstall, reinstall Valet Linux+ directly from the app
1. **Daemon Control** - Start, stop, restart, status
2. **Site Management** - Park, link, unlink, paths, forget
3. **SSL/TLS** - Secure, unsecure with certificate management
4. **PHP Versioning** - Global version switch, per-site isolation
5. **Service Proxying** - Proxy external services to domains
6. **Logging** - View and stream service logs
7. **Diagnostics** - Health checks and troubleshooting

### ❌ Missing Features (Phases 8-15)

#### Phase 8 — Database Management
**7 commands** - Full MySQL/MariaDB database lifecycle management

#### Phase 9 — Browser Integration
**1 command** - Quick open site in default browser

#### Phase 10 — Ngrok Sharing
**2 commands** - Share local sites publicly via ngrok tunnels

#### Phase 11 — Driver Detection
**2 commands** - Display current Valet driver and PHP binary paths

#### Phase 12 — Command Proxies
**2 commands** - Proxy composer and PHP commands through Valet

#### Phase 13 — Editor Integration
**4 commands** - Open projects in VS Code, PHPStorm, Sublime, Atom

#### Phase 14 — Utilities
**2 commands** - Update Valet, check for updates

#### Phase 15 — Configuration
**2 commands** - Set custom port, change default TLD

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

**Status:** ❌ Missing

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

Two views:

**If Valet installed:**
- Green success card showing "Valet Linux+ is Installed"
- "Reinstall" button (outline, with RotateCw icon)
- "Uninstall" button (destructive, with Trash2 icon)

**If Valet not installed:**
- System Requirements card with checkmarks/X for each:
  - PHP (>= 8.1)
  - Composer (>= 2.0)
  - Nginx
  - PHP-FPM
  - Dnsmasq
  - wget or curl
  - Sudo access
- Yellow warning card if requirements not met
- Installation card with installer URL and "Install Valet Linux+" button
- Button disabled until all requirements met

#### Files to Create

| File | Purpose |
|------|---------|
| `app/Contracts/ValetInstallationServiceInterface.php` | Installation interface |
| `app/Services/ValetInstallationService.php` | Installation implementation |
| `app/Http/Controllers/ValetInstallationController.php` | Endpoints |
| `resources/js/pages/valet/install.jsx` | Installation UI |

---

### Phase 1 — Foundation

**Goal:** Basic Valet detection and service status display.

**Backend:**
- `ValetService` — `isInstalled()`, `getVersion()`, `domain()`, `getServiceStatus()`
- `ValetController` — Dashboard with service status cards
- Routes: `GET /valet`

**Frontend:**
- `valet/dashboard.jsx` — Service status cards (Nginx, PHP-FPM, DnsMasq)

---

### Phase 2 — Site Management

**Goal:** Visual interface for linked and parked sites.

**Backend:**
- `ValetSiteService` — `listLinkedSites()`, `listParkedPaths()`, `link()`, `unlink()`, `park()`
- `ValetSiteController` — Sites index + link/park endpoints
- Routes: `GET /valet/sites`, `POST /valet/sites/link`

**Frontend:**
- `valet/sites.jsx` — Sites table with Link/Unlink actions

---

### Phase 3 — SSL/TLS Management

**Backend:**
- `ValetSiteService` — `secure()`, `unsecure()`, `isSecured()`

**Frontend:**
- SSL toggle per site row with lock/unlock icon

---

### Phase 4 — PHP Version Isolation

**Backend:**
- `ValetSiteService` — `isolate()`, `unisolate()`, `getIsolatedVersion()`

**Frontend:**
- PHP version dropdown per site (8.0, 8.1, 8.2, 8.3, 8.4, "Global")

---

### Phase 5 — Service Proxying

**Backend:**
- `ValetSiteService` — `listProxies()`, `proxy()`, `unproxy()`
- `ValetProxyController`

**Frontend:**
- `valet/proxies.jsx` — Proxies table

---

### Phase 6 — Log Viewing

**Backend:**
- `ValetService` — `getLogs()`, `streamLogs()`
- `ValetLogController` — SSE streaming endpoint

**Frontend:**
- `valet/logs.jsx` — Terminal-style log viewer with real-time updates

---

### Phase 7 — Diagnostics

**Status:** ✅ Implemented

**Backend:**
- `ValetService` — `runDiagnostics()` returns structured health checks

**Frontend:**
- `valet/diagnostics.jsx` — Health check list with pass/fail status

---

### Phase 8 — Database Management

**Status:** ❌ Missing

**Goal:** Full MySQL/MariaDB database lifecycle management through visual interface.

#### Backend

**`ValetDatabaseService`** (`app/Services/ValetDatabaseService.php`)
```php
interface ValetDatabaseServiceInterface
{
    public function listDatabases(): array;
    public function createDatabase(string $name): void;
    public function dropDatabase(string $name): void;
    public function exportDatabase(string $name): string; // Returns SQL dump path
    public function importDatabase(string $file, ?string $databaseName = null): void;
    public function configureDatabase(): void; // Prompts for MySQL root password
    public function resetDatabase(string $name): void; // Drop and recreate
}
```

**`ValetDatabaseController`** (`app/Http/Controllers/ValetDatabaseController.php`)
```php
public function index(): Response // List all databases with sizes
public function create(Request $request): RedirectResponse // Create new database
public function drop(Request $request): RedirectResponse // Drop database
public function export(string $name): BinaryFileResponse // Download SQL dump
public function import(Request $request): RedirectResponse // Import SQL file
public function configure(Request $request): RedirectResponse // Set MySQL credentials
```

#### Frontend

**`resources/js/pages/valet/databases.jsx`**
- Database list table with: Name, Size, Tables Count, Actions
- "Create Database" button → modal with name input
- "Import Database" button → file picker for SQL files
- Per-database actions: Export (download), Drop, Reset
- Configuration section: MySQL host/port, root password (stored securely)

#### Database Schema

**`valet_databases`** (Optional - can use direct Valet CLI)
```php
Schema::create('valet_databases', function (Blueprint $table) {
    $table->id();
    $table->string('name')->unique();
    $table->string('charset')->default('utf8mb4');
    $table->string('collation')->default('utf8mb4_unicode_ci');
    $table->unsignedInteger('size_bytes')->nullable();
    $table->unsignedInteger('tables_count')->nullable();
    $table->timestamps();
});
```

---

### Phase 9 — Browser Integration

**Status:** ❌ Missing

**Goal:** Quick-open sites in default browser from UI.

#### Backend

**Extend `ValetSiteService`:**
```php
public function openSite(string $site): string // Returns full URL
```

**`ValetSiteController`:**
```php
public function open(Request $request): RedirectResponse
{
    $site = $request->input('site');
    $url = $this->siteService->openSite($site);
    return redirect()->away($url);
}
```

#### Frontend

- Add "Open in Browser" button to each site row
- Icon: ExternalLink or Globe
- Opens site in new tab/window

---

### Phase 10 — Ngrok Sharing

**Status:** ❌ Missing

**Goal:** Share local sites publicly via ngrok tunnels with visual management.

#### Backend

**`ValetNgrokService`** (`app/Services/ValetNgrokService.php`)
```php
interface ValetNgrokServiceInterface
{
    public function shareSite(string $site): array; // Returns share URL and PID
    public function fetchShareUrl(): ?string; // Get active ngrok URL
    public function stopSharing(): void; // Kill ngrok process
    public function isSharing(): bool; // Check if ngrok is running
}
```

**`ValetNgrokController`** (`app/Http/Controllers/ValetNgrokController.php`)
```php
public function share(Request $request): JsonResponse // Start sharing
public function status(): JsonResponse // Get current share URL
public function stop(): JsonResponse // Stop sharing
```

#### Frontend

**`resources/js/pages/valet/share.jsx`** (or integrate into sites page)
- "Share Site" button per site → starts ngrok tunnel
- Display active share URL with copy button
- Show tunnel status (Active/Inactive)
- "Stop Sharing" button
- QR code for mobile access to shared URL

---

### Phase 11 — Driver Detection

**Status:** ❌ Missing

**Goal:** Display current Valet driver and PHP binary paths for debugging.

#### Backend

**Extend `ValetService`:**
```php
public function which(): string; // Returns current driver name
public function whichPhp(): string; // Returns active PHP binary path
public function getDriverInfo(): array; // Structured driver information
```

**`ValetController`:**
```php
public function driverInfo(): JsonResponse // Return driver + PHP info
```

#### Frontend

- Add "System Info" section to dashboard
- Display:
  - Current Valet driver (usually "linux")
  - Active PHP binary path
  - PHP version (link to existing PHP isolation info)
  - Nginx version
- Use in Diagnostics page for detailed troubleshooting

---

### Phase 12 — Command Proxies

**Status:** ❌ Missing

**Goal:** Execute Composer and PHP commands through Valet's proxy mechanism.

#### Backend

**`ValetProxyCommandService`** (`app/Services/ValetProxyCommandService.php`)
```php
interface ValetProxyCommandServiceInterface
{
    public function proxyComposer(array $command): ProcessResult;
    public function proxyPhp(array $command): ProcessResult;
}
```

**`ValetProxyCommandController`**:
```php
public function composer(Request $request): JsonResponse // Proxy composer commands
public function php(Request $request): JsonResponse // Proxy php commands
```

#### Frontend

**`resources/js/pages/valet/terminal.jsx`**
- Integrated terminal for running Composer/PHP commands
- Command history
- Output display with syntax highlighting
- Common commands quick-pick:
  - `composer install`
  - `composer update`
  - `composer require <package>`
  - `php artisan migrate`
  - `php artisan optimize`

---

### Phase 13 — Editor Integration

**Status:** ❌ Missing

**Goal:** Open projects directly in configured editors (VS Code, PHPStorm, Sublime, Atom).

#### Backend

**`ValetEditorService`** (`app/Services/ValetEditorService.php`)
```php
interface ValetEditorServiceInterface
{
    public function openInEditor(string $path, string $editor): void;
    public function getAvailableEditors(): array; // Detect installed editors
    public function getDefaultEditor(): ?string;
}
```

**`ValetEditorController`**:
```php
public function open(Request $request): RedirectResponse // Open project in editor
public function editors(): JsonResponse // List available editors
public function setDefault(Request $request): RedirectResponse // Set default editor
```

#### Frontend

- Add "Open in [Editor]" dropdown to each site row
- Detect installed editors and show only available ones
- Store user's preferred editor in app settings
- Quick keyboard shortcut (e.g., Ctrl+O) to open current site

---

### Phase 14 — Utilities

**Status:** ❌ Missing

**Goal:** Update Valet and check for new versions.

#### Backend

**Extend `ValetService`:**
```php
public function update(): void; // Run valet update
public function isLatest(): bool; // Check if current version is latest
public function getLatestVersion(): ?string; // Fetch latest from GitHub
```

**`ValetController`:**
```php
public function update(): RedirectResponse // Update Valet to latest
public function checkUpdate(): JsonResponse // Check for updates
```

#### Frontend

- Add "Check for Updates" button in settings
- Show current version and latest version
- "Update Now" button when new version available
- Update progress indicator
- Changelog display after update

---

### Phase 15 — Configuration

**Status:** ❌ Missing

**Goal:** Configure Valet TLD and custom port settings.

#### Backend

**Extend `ValetService`:**
```php
public function setDomain(string $tld): void; // Change default TLD (.test, .app, etc.)
public function setPort(int $port): void; // Set custom port for Valet
public function getConfig(): array; // Get all config values
```

**`ValetConfigController`** (`app/Http/Controllers/ValetConfigController.php`):
```php
public function index(): Response // Config page
public function updateDomain(Request $request): RedirectResponse
public function updatePort(Request $request): RedirectResponse
```

#### Frontend

**`resources/js/pages/valet/config.jsx`**
- TLD selector: `.test`, `.app`, `.local`, `.dev`, or custom
- Port input field (default: 80)
- "Apply Configuration" button
- Warning about restarting services after config change
- Display current TLD on all site names

---

## Files to Create

### Phase 1-7 (Already Implemented ✅)

| File | Purpose | Status |
|------|---------|--------|
| `app/Contracts/ValetServiceInterface.php` | Service interface | ✅ Created |
| `app/Contracts/ValetSiteServiceInterface.php` | Site service interface | ✅ Created |
| `app/Services/ValetService.php` | Core service implementation | ✅ Created |
| `app/Services/ValetSiteService.php` | Site management implementation | ✅ Created |
| `app/Services/ValetProxyService.php` | Proxy service implementation | ✅ Created |
| `app/Http/Controllers/ValetController.php` | Dashboard + daemon endpoints | ✅ Created |
| `app/Http/Controllers/ValetSiteController.php` | Site CRUD + SSL + isolation | ✅ Created |
| `app/Http/Controllers/ValetLogController.php` | Log streaming | ✅ Created |
| `app/Http/Controllers/ValetProxyController.php` | Proxy management | ✅ Created |
| `app/Http/Controllers/ValetDiagnosticsController.php` | Diagnostics | ✅ Created |
| `resources/js/pages/valet/dashboard.jsx` | Dashboard UI | ✅ Created |
| `resources/js/pages/valet/sites.jsx` | Sites table UI | ✅ Created |
| `resources/js/pages/valet/proxies.jsx` | Proxies table UI | ✅ Created |
| `resources/js/pages/valet/logs.jsx` | Log viewer UI | ✅ Created |
| `resources/js/pages/valet/diagnostics.jsx` | Diagnostics UI | ✅ Created |

### Phase 8 — Database Management (❌ Missing)

| File | Purpose |
|------|---------|
| `app/Contracts/ValetDatabaseServiceInterface.php` | Database service interface |
| `app/Services/ValetDatabaseService.php` | Database management implementation |
| `app/Http/Controllers/ValetDatabaseController.php` | Database CRUD endpoints |
| `app/Http/Requests/CreateDatabaseRequest.php` | DB creation validation |
| `app/Http/Requests/ImportDatabaseRequest.php` | DB import validation |
| `resources/js/pages/valet/databases.jsx` | Database management UI |

### Phase 9 — Browser Integration (❌ Missing)

| File | Purpose |
|------|---------|
| Extend `ValetSiteService` with `openSite()` method |
| Add route: `GET /valet/sites/open` |

### Phase 10 — Ngrok Sharing (❌ Missing)

| File | Purpose |
|------|---------|
| `app/Contracts/ValetNgrokServiceInterface.php` | Ngrok service interface |
| `app/Services/ValetNgrokService.php` | Ngrok tunnel management |
| `app/Http/Controllers/ValetNgrokController.php` | Share endpoints |
| `resources/js/components/valet/share-button.jsx` | Share button component |
| `resources/js/pages/valet/share.jsx` | Share management UI |

### Phase 11 — Driver Detection (❌ Missing)

| File | Purpose |
|------|---------|
| Extend `ValetService` with `which()`, `whichPhp()`, `getDriverInfo()` |
| Add route: `GET /valet/driver-info` |
| Extend dashboard with driver info section |

### Phase 12 — Command Proxies (❌ Missing)

| File | Purpose |
|------|---------|
| `app/Contracts/ValetProxyCommandServiceInterface.php` | Command proxy interface |
| `app/Services/ValetProxyCommandService.php` | Composer/PHP proxy implementation |
| `app/Http/Controllers/ValetProxyCommandController.php` | Command execution endpoints |
| `resources/js/pages/valet/terminal.jsx` | Terminal UI component |

### Phase 13 — Editor Integration (❌ Missing)

| File | Purpose |
|------|---------|
| `app/Contracts/ValetEditorServiceInterface.php` | Editor service interface |
| `app/Services/ValetEditorService.php` | Editor detection and opening |
| `app/Http/Controllers/ValetEditorController.php` | Editor endpoints |
| `resources/js/components/valet/editor-dropdown.jsx` | Editor selector component |

### Phase 14 — Utilities (❌ Missing)

| File | Purpose |
|------|---------|
| Extend `ValetService` with `update()`, `isLatest()`, `getLatestVersion()` |
| Add routes: `POST /valet/update`, `GET /valet/check-update` |
| Add update UI to settings page |

### Phase 15 — Configuration (❌ Missing)

| File | Purpose |
|------|---------|
| `app/Http/Controllers/ValetConfigController.php` | Config endpoints |
| `app/Http/Requests/UpdateDomainRequest.php` | TLD validation |
| `app/Http/Requests/UpdatePortRequest.php` | Port validation |
| `resources/js/pages/valet/config.jsx` | Configuration UI |

### Database Migrations (Optional - can use direct CLI)

| File | Purpose |
|------|---------|
| `database/migrations/xxxx_create_valet_databases_table.php` | Local database cache |
| `database/migrations/xxxx_create_valet_ngrok_tunnels_table.php` | Active ngrok sessions |

---

## Routes

All routes should be defined in `routes/web.php`:

```php
Route::prefix('valet')->name('valet.')->group(function () {
    // Phase 1: Dashboard & Daemons
    Route::get('/', [ValetController::class, 'dashboard'])->name('dashboard');
    Route::get('/status', [ValetController::class, 'status'])->name('status');
    Route::post('/start', [ValetController::class, 'start'])->name('start');
    Route::post('/stop', [ValetController::class, 'stop'])->name('stop');
    Route::post('/restart', [ValetController::class, 'restart'])->name('restart');

    // Phase 2: Site Management
    Route::prefix('sites')->name('sites.')->group(function () {
        Route::get('/', [ValetSiteController::class, 'index'])->name('index');
        Route::post('/link', [ValetSiteController::class, 'link'])->name('link');
        Route::post('/unlink', [ValetSiteController::class, 'unlink'])->name('unlink');
        Route::post('/park', [ValetSiteController::class, 'park'])->name('park');
        Route::post('/forget', [ValetSiteController::class, 'forget'])->name('forget');
        Route::get('/open', [ValetSiteController::class, 'open'])->name('open'); // Phase 9
    });

    // Phase 3: SSL
    Route::post('/secure', [ValetSiteController::class, 'secure'])->name('secure');
    Route::post('/unsecure', [ValetSiteController::class, 'unsecure'])->name('unsecure');

    // Phase 4: PHP Isolation
    Route::post('/isolate', [ValetSiteController::class, 'isolate'])->name('isolate');
    Route::post('/unisolate', [ValetSiteController::class, 'unisolate'])->name('unisolate');

    // Phase 5: Proxies
    Route::prefix('proxies')->name('proxies.')->group(function () {
        Route::get('/', [ValetProxyController::class, 'index'])->name('index');
        Route::post('/', [ValetProxyController::class, 'proxy'])->name('create');
        Route::delete('{name}', [ValetProxyController::class, 'unproxy'])->name('delete');
        Route::post('/secure', [ValetProxyController::class, 'secure'])->name('secure');
        Route::post('/unsecure', [ValetProxyController::class, 'unsecure'])->name('unsecure');
    });

    // Phase 6: Logs
    Route::prefix('logs')->name('logs.')->group(function () {
        Route::get('/', [ValetLogController::class, 'index'])->name('index');
        Route::get('/get', [ValetLogController::class, 'getLogs'])->name('get');
        Route::get('/stream', [ValetLogController::class, 'streamLogs'])->name('stream');
    });

    // Phase 7: Diagnostics
    Route::prefix('diagnostics')->name('diagnostics.')->group(function () {
        Route::get('/', [ValetDiagnosticsController::class, 'index'])->name('index');
        Route::post('/run', [ValetDiagnosticsController::class, 'run'])->name('run');
    });

    // Phase 8: Database
    Route::prefix('database')->name('database.')->group(function () {
        Route::get('/', [ValetDatabaseController::class, 'index'])->name('index');
        Route::post('/create', [ValetDatabaseController::class, 'create'])->name('create');
        Route::post('/drop', [ValetDatabaseController::class, 'drop'])->name('drop');
        Route::get('/export/{name}', [ValetDatabaseController::class, 'export'])->name('export');
        Route::post('/import', [ValetDatabaseController::class, 'import'])->name('import');
        Route::post('/reset', [ValetDatabaseController::class, 'reset'])->name('reset');
        Route::post('/configure', [ValetDatabaseController::class, 'configure'])->name('configure');
    });

    // Phase 10: Ngrok Sharing
    Route::prefix('share')->name('share.')->group(function () {
        Route::get('/', [ValetNgrokController::class, 'index'])->name('index');
        Route::post('/', [ValetNgrokController::class, 'share'])->name('start');
        Route::get('/status', [ValetNgrokController::class, 'status'])->name('status');
        Route::post('/stop', [ValetNgrokController::class, 'stop'])->name('stop');
    });

    // Phase 11: Driver Info
    Route::get('/driver-info', [ValetController::class, 'driverInfo'])->name('driver-info');

    // Phase 12: Command Proxy
    Route::prefix('proxy')->name('proxy.')->group(function () {
        Route::post('/composer', [ValetProxyCommandController::class, 'composer'])->name('composer');
        Route::post('/php', [ValetProxyCommandController::class, 'php'])->name('php');
    });

    // Phase 13: Editor Integration
    Route::prefix('editor')->name('editor.')->group(function () {
        Route::get('/', [ValetEditorController::class, 'editors'])->name('list');
        Route::post('/open', [ValetEditorController::class, 'open'])->name('open');
        Route::post('/default', [ValetEditorController::class, 'setDefault'])->name('set-default');
    });

    // Phase 14: Update
    Route::prefix('update')->name('update.')->group(function () {
        Route::get('/check', [ValetController::class, 'checkUpdate'])->name('check');
        Route::post('/', [ValetController::class, 'update'])->name('run');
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

## Sidebar Integration

Add Valet section to `resources/js/components/app-sidebar.jsx`:

```jsx
import {
    LayoutDashboard,
    Download,
    Globe,
    Network,
    Database,
    ScrollText,
    Activity,
    Terminal,
    Share2,
    Settings,
} from 'lucide-react'

// In the sidebar items array:
{
    title: 'Valet',
    items: [
        { title: 'Dashboard', url: '/valet', icon: LayoutDashboard },
        { title: 'Install Valet', url: '/valet/install', icon: Download }, // Phase 0
        { title: 'Sites', url: '/valet/sites', icon: Globe },
        { title: 'Proxies', url: '/valet/proxies', icon: Network },
        { title: 'Databases', url: '/valet/databases', icon: Database }, // Phase 8
        { title: 'Logs', url: '/valet/logs', icon: ScrollText },
        { title: 'Diagnostics', url: '/valet/diagnostics', icon: Activity },
        { title: 'Terminal', url: '/valet/terminal', icon: Terminal }, // Phase 12
        { title: 'Share', url: '/valet/share', icon: Share2 }, // Phase 10
        { title: 'Config', url: '/valet/config', icon: Settings }, // Phase 15
    ],
},
```

---

## Notes

1. **Valet config location:** `~/.config/valet/` on Linux
2. **Site isolation stored in:** `~/.config/valet/sites/{site}.php_version`
3. **Certificates stored in:** `~/.config/valet/Certificates/`
4. **Default TLD:** `.test` (configurable)
5. **Services to manage:** `nginx`, `php{x.y}-fpm`, `dnsmasq`
6. **Sudo requirement:** Many operations need elevated privileges—reuse `AppSetting::getValue('sudo_password')` pattern from `PhpVersionService`
7. **Ngrok dependency:** Phase 10 requires ngrok to be installed separately
8. **MySQL requirement:** Phase 8 requires MySQL/MariaDB to be installed and configured
9. **Editor detection:** Phase 13 needs to check for editors in standard PATH locations

---

## Phase Priority & Dependencies

### Critical Priority (Required for App to Function)

| Phase | Feature | Estimated Effort | Dependencies |
|-------|---------|------------------|--------------|
| **Phase 0** | Valet Installation/Uninstall/Reinstall | 6-8 hours | wget/curl, sudo |

### High Priority (Core Developer Workflow)
| Phase | Feature | Estimated Effort | Dependencies |
|-------|---------|------------------|--------------|
| **Phase 9** | Browser Integration | 1-2 hours | None |
| **Phase 8** | Database Management | 4-6 hours | MySQL/MariaDB |
| **Phase 13** | Editor Integration | 2-3 hours | None |
| **Phase 15** | Configuration (TLD/Port) | 2-3 hours | None |

### Medium Priority (Enhanced Productivity)
| Phase | Feature | Estimated Effort | Dependencies |
|-------|---------|------------------|--------------|
| **Phase 10** | Ngrok Sharing | 4-6 hours | ngrok binary |
| **Phase 12** | Command Proxies (Terminal) | 6-8 hours | None |
| **Phase 14** | Update Utilities | 2-3 hours | GitHub API |

### Low Priority (Nice to Have)
| Phase | Feature | Estimated Effort | Dependencies |
|-------|---------|------------------|--------------|
| **Phase 11** | Driver Detection | 1-2 hours | None |

---

## Recommended Implementation Order

For maximum developer impact, implement remaining phases in this order:

1. **Phase 0** (Installation) — CRITICAL: App cannot function without Valet installed
2. **Phase 9** (Browser Integration) — Quick win, frequently used
3. **Phase 13** (Editor Integration) — Another quick win, high utility
4. **Phase 15** (Configuration) — Important for custom TLDs
5. **Phase 8** (Database Management) — Critical for full-stack development
6. **Phase 10** (Ngrok Sharing) — Useful for collaboration
7. **Phase 12** (Terminal) — Advanced feature, power user focused
8. **Phase 14** (Update Utilities) — Maintenance feature
9. **Phase 11** (Driver Detection) — Debugging aid

---
