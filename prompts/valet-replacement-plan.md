# Valet Linux+ Replacement — Visual Interface Plan

> Stack: Laravel 12 · NativePHP 1.3 · Inertia.js v2 · React 18 · Tailwind v4 · SQLite

---

## Context

**Goal:** Replace Valet Linux+ CLI with a visual interface in TunnelManager. Valet Linux+ provides essential local development services for PHP developers on Linux.

**Why:** Developers benefit from a GUI that visualizes sites, SSL status, PHP versions per site, and service health—all in one place rather than memorizing CLI commands.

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

**Backend:**
- `ValetService` — `runDiagnostics()` returns structured health checks

**Frontend:**
- `valet/diagnostics.jsx` — Health check list with pass/fail status

---

## Files to Create

| File | Purpose |
|------|---------|
| `app/Contracts/ValetServiceInterface.php` | Service interface |
| `app/Contracts/ValetSiteServiceInterface.php` | Site service interface |
| `app/Services/ValetService.php` | Core service implementation |
| `app/Services/ValetSiteService.php` | Site management implementation |
| `app/Http/Controllers/ValetController.php` | Dashboard + daemon endpoints |
| `app/Http/Controllers/ValetSiteController.php` | Site CRUD + SSL + isolation |
| `app/Http/Controllers/ValetLogController.php` | Log streaming |
| `app/Http/Controllers/ValetProxyController.php` | Proxy management |
| `app/Http/Requests/LinkSiteRequest.php` | Form validation |
| `app/Http/Requests/ProxyRequest.php` | Form validation |
| `resources/js/pages/valet/dashboard.jsx` | Dashboard UI |
| `resources/js/pages/valet/sites.jsx` | Sites table UI |
| `resources/js/pages/valet/proxies.jsx` | Proxies table UI |
| `resources/js/pages/valet/logs.jsx` | Log viewer UI |
| `resources/js/pages/valet/diagnostics.jsx` | Diagnostics UI |
| `database/migrations/xxxx_create_valet_sites_table.php` | Sites table |
| `database/migrations/xxxx_create_valet_parked_paths_table.php` | Parked paths |
| `database/migrations/xxxx_create_valet_proxies_table.php` | Proxies |

---

## Notes

1. **Valet config location:** `~/.config/valet/` on Linux
2. **Site isolation stored in:** `~/.config/valet/sites/{site}.php_version`
3. **Certificates stored in:** `~/.config/valet/Certificates/`
4. **Default TLD:** `.test` (configurable)
5. **Services to manage:** `nginx`, `php{x.y}-fpm`, `dnsmasq`
6. **Sudo requirement:** Many operations need elevated privileges—reuse `AppSetting::getValue('sudo_password')` pattern from `PhpVersionService`
