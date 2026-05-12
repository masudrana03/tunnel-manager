# Tunnel Manager: Valet Independence Plan

> **Goal:** Remove valet-linux-plus (VLP) dependency entirely. Tunnel Manager will manage nginx, PHP-FPM, dnsmasq, SSL, site linking, proxies, and MySQL directly — no `valet` CLI call anywhere.

> **Architecture:** Replace all `new Process(['valet', ...])` calls with native implementations using `systemctl`, file manipulation, `symlink`, nginx config stubs, openssl CLI, and MySQL CLI directly. Reuse VLP's proven config stubs but embed them in Tunnel Manager.

> **Tech Stack:** PHP 8.2+, Laravel, Symfony Process, NativePHP, nginx, PHP-FPM, dnsmasq, openssl, mysql CLI

---

## Current State Analysis

### What TM calls via `valet` CLI (41 calls across 7 services)

| valet command | Used in | Native replacement |
|---|---|---|
| `valet start` | ValetService | `systemctl start nginx phpX.Y-fpm dnsmasq` |
| `valet stop` | ValetService | `systemctl stop nginx phpX.Y-fpm dnsmasq` |
| `valet restart` | ValetService | `systemctl restart nginx phpX.Y-fpm dnsmasq` |
| `valet --version` | ValetService | Remove — no VLP version needed |
| `valet domain <tld>` | ValetService | Edit `~/.config/valet/config.json` + dnsmasq config |
| `valet port <n>` | ValetService | Edit nginx valet.conf stub + restart nginx |
| `valet diagnose` | ValetService | Custom diagnostic checks (systemctl + file checks) |
| `valet which` | ValetService | Remove — TM knows its own paths |
| `valet which-php` | ValetService | `update-alternatives --query php` or `php -v` |
| `valet update` | ValetService | Remove — no VLP to update |
| `valet links --json` | ValetSiteService | Scan `~/.config/valet/Sites/` symlinks |
| `valet link <name>` | ValetSiteService | Create symlink in `~/.config/valet/Sites/` |
| `valet unlink <name>` | ValetSiteService | Remove symlink from `~/.config/valet/Sites/` |
| `valet park` | ValetSiteService | Add path to config.json `paths` array |
| `valet forget <path>` | ValetSiteService | Remove path from config.json `paths` array |
| `valet secure <site>` | ValetSiteService | Generate cert + write nginx secure config |
| `valet unsecure <site>` | ValetSiteService | Remove cert + nginx secure config |
| `valet isolate <ver>` | ValetSiteService | Write site nginx config with specific PHP socket |
| `valet unisolate` | ValetSiteService | Remove site-specific nginx config |
| `valet proxies --json` | ValetProxyService | Scan `~/.config/valet/Nginx/` for proxy configs |
| `valet proxy <n> <u>` | ValetProxyService | Write nginx proxy config |
| `valet unproxy <name>` | ValetProxyService | Remove nginx proxy config |
| `valet db:list` | ValetDatabaseService | **Already have MysqlService — MERGE** |
| `valet db:create <n>` | ValetDatabaseService | **Already have MysqlService — MERGE** |
| `valet db:drop <n>` | ValetDatabaseService | **Already have MysqlService — MERGE** |
| `valet db:export <n>` | ValetDatabaseService | **Already have MysqlService — MERGE** |
| `valet db:import <f>` | ValetDatabaseService | **Already have MysqlService — MERGE** |
| `valet db:reset <n>` | ValetDatabaseService | **Already have MysqlService — MERGE** |
| `valet share <site>` | ValetNgrokService | `ngrok http <site>.tld:80` directly |
| `valet fetch-share-url` | ValetNgrokService | ngrok API `localhost:4040/api/tunnels` |
| `valet composer` | ValetProxyCommandService | `composer` directly |
| `valet php` | ValetProxyCommandService | `php` directly |
| `valet php artisan` | ValetProxyCommandService | `php artisan` directly |

### Already Independent Services (keep as-is)
- **MysqlService** — uses `mysql` CLI directly, PDO connections
- **ComposerService** — uses `composer` directly
- **NodeService** — uses `node`/`npm` directly
- **PhpVersionService** — mostly independent (systemctl, update-alternatives)

### Files to DELETE (after migration)
- `app/Services/ValetService.php` → replaced by `ServerService`
- `app/Services/ValetSiteService.php` → replaced by `SiteService`
- `app/Services/ValetDatabaseService.php` → merged into `MysqlService`
- `app/Services/ValetProxyService.php` → replaced by `ProxyService`
- `app/Services/ValetProxyCommandService.php` → replaced by `CommandService`
- `app/Services/ValetNgrokService.php` → replaced by `NgrokService`
- `app/Services/ValetInstallationService.php` → replaced by `SetupService`
- All corresponding contracts in `app/Contracts/Valet*Interface.php`

### Files to KEEP (rename/update)
- `app/Services/PhpVersionService.php` — strip valet calls, keep native probes
- `app/Services/MysqlService.php` — absorb ValetDatabaseService methods

---

## Implementation Phases

### Phase 1: Foundation — Config & Filesystem Layer
**Estimated: 3-4 tasks**

The core building block. Everything else depends on reading/writing valet config directly.

#### Task 1.1: Create `ValetConfigRepository`
- **Create:** `app/Services/Native/ValetConfigRepository.php`
- Single class to read/write `~/.config/valet/config.json`
- Methods: `getDomain()`, `setDomain()`, `getPort()`, `setPort()`, `getPaths()`, `addPath()`, `removePath()`, `getPhpVersion()`, `setPhpVersion()`, `getMysqlConfig()`, `setMysqlConfig()`, `getPath()`
- Pure file I/O — zero Process calls

#### Task 1.2: Create `FileSystemHelper`
- **Create:** `app/Services/Native/FileSystemHelper.php`
- Wrap common file operations: `ensureDir()`, `symlink()`, `unlink()`, `put()`, `get()`, `backup()`, `restore()`, `chown()`
- Centralized error handling, permission management

#### Task 1.3: Create `SystemService`
- **Create:** `app/Services/Native/SystemService.php`
- Methods: `start(name)`, `stop(name)`, `restart(name)`, `status(name)`, `isEnabled(name)`, `enable(name)`, `disable(name)`
- Wraps `systemctl` commands
- Support for sudo password via AppSetting (already implemented in PhpVersionService)

#### Task 1.4: Create `NginxConfigManager`
- **Create:** `app/Services/Native/NginxConfigManager.php`
- Port VLP stubs: `nginx.conf`, `valet.conf`, `fastcgi_params`, `secure.valet.conf`, `proxy.valet.conf`, `isolated.valet.conf`
- Methods: `installBaseConfig()`, `installServerConfig()`, `installSecureSite()`, `installProxy()`, `installIsolatedSite()`, `removeSiteConfig()`, `configuredSites()`
- Stubs embedded as PHP constants or stored in `resources/stubs/valet/`

---

### Phase 2: Site Management (replace ValetSiteService)
**Estimated: 4-5 tasks**

#### Task 2.1: Create `SiteLinkService`
- **Create:** `app/Services/Native/SiteLinkService.php`
- `link(path, name)` — create symlink in `~/.config/valet/Sites/`
- `unlink(name)` — remove symlink
- `links()` — scan Sites dir, readlink, check certs, build response
- Read domain from ValetConfigRepository

#### Task 2.2: Create `SiteParkService`
- **Create:** `app/Services/Native/SiteParkService.php`
- `park(path)` — add to config.json paths
- `forget(path)` — remove from config.json paths
- `parkedPaths()` — read paths from config, filter existing dirs
- `sitesByPath(path)` — scan dir for subdirectories

#### Task 2.3: Create `CertificateService`
- **Create:** `app/Services/Native/CertificateService.php`
- Port VLP's `SiteSecure` logic: CA generation, site cert signing, nginx secure config writing
- Methods: `createCA()`, `createCert(site)`, `removeCert(site)`, `isSecured(site)`, `secureSite(site)`, `unsecureSite(site)`
- Uses `openssl` CLI via Process

#### Task 2.4: Create `SiteIsolationService`
- **Create:** `app/Services/Native/SiteIsolationService.php`
- `isolate(site, phpVersion)` — write nginx config pointing to specific PHP-FPM socket
- `unisolate(site)` — remove site-specific config, revert to global
- `getIsolatedVersion(site)` — read from config or nginx file

#### Task 2.5: Update `ValetSiteController` → rename to `SiteController`
- **Modify:** `app/Http/Controllers/ValetSiteController.php`
- Replace ValetSiteService injection with new native services
- Keep same route names/structure — zero frontend changes

---

### Phase 3: Server Management (replace ValetService)
**Estimated: 3 tasks**

#### Task 3.1: Create `ServerService`
- **Create:** `app/Services/Native/ServerService.php`
- `start()` — start nginx + php-fpm + dnsmasq via SystemService
- `stop()` — stop all services
- `restart()` — restart all services
- `status()` — check all 3 services, return array
- `getLogs(service)` — read log files directly
- `runDiagnostics()` — check config exists, services running, dns resolving

#### Task 3.2: Create `DnsMasqService`
- **Create:** `app/Services/Native/DnsMasqService.php`
- Port VLP's `DnsMasq` class
- `install(domain)` — write dnsmasq config, restart
- `updateDomain(newDomain)` — rewrite config, restart
- `uninstall()` — cleanup configs

#### Task 3.3: Create `PhpFpmService`
- **Create:** `app/Services/Native/PhpFpmService.php`
- Port VLP's `PhpFpm` key methods
- `install(version)` — install fpm config stub, enable service
- `switchVersion(version)` — update config, nginx, restart
- `restart(version)` — systemctl restart
- `socketFileName(version)` — return `valetXY.sock`

---

### Phase 4: Database Merge (eliminate ValetDatabaseService)
**Estimated: 2 tasks**

#### Task 4.1: Merge ValetDatabaseService into MysqlService
- **Modify:** `app/Services/MysqlService.php`
- Add: `listDatabases()`, `exportDatabase()`, `importDatabase()`, `resetDatabase()`
- Use MysqlConnection model (already exists) + PDO directly
- Delete `ValetDatabaseService.php` and its interface

#### Task 4.2: Update `ValetDatabaseController`
- **Modify:** `app/Http/Controllers/ValetDatabaseController.php`
- Replace ValetDatabaseService → MysqlService

---

### Phase 5: Proxy & Commands (replace ValetProxyService + ValetProxyCommandService)
**Estimated: 2 tasks**

#### Task 5.1: Create `ProxyService`
- **Create:** `app/Services/Native/ProxyService.php`
- `listProxies()` — scan nginx config dir for proxy entries
- `proxy(name, url)` — write nginx proxy config + restart nginx
- `unproxy(name)` — remove config + restart
- Secure/unsecure via CertificateService

#### Task 5.2: Create `CommandService`
- **Create:** `app/Services/Native/CommandService.php`
- `composer(args, cwd)` — run composer directly
- `php(args, cwd)` — run php directly
- `artisan(args, cwd)` — run php artisan directly
- No valet wrapping — direct binary execution

---

### Phase 6: Ngrok Independence (replace ValetNgrokService)
**Estimated: 1 task**

#### Task 6.1: Create `NgrokService`
- **Create:** `app/Services/Native/NgrokService.php`
- `share(site)` — build URL from domain config, run `ngrok http` directly
- `fetchUrl()` — query ngrok API at `localhost:4040/api/tunnels`
- `stop()` — kill ngrok process
- `isSharing()` — check PID/process
- `isInstalled()` — `which ngrok`

---

### Phase 7: Setup Wizard (replace ValetInstallationService)
**Estimated: 2 tasks**

#### Task 7.1: Create `SetupService`
- **Create:** `app/Services/Native/SetupService.php`
- `install()` — run all setup: nginx config, dnsmasq, php-fpm config, create config.json, directories
- `uninstall()` — cleanup all configs
- `checkRequirements()` — check nginx, php-fpm, dnsmasq, mysql, sudo
- `isInstalled()` — check if config.json exists (not valet binary)

#### Task 7.2: Update PhpVersionService
- **Modify:** `app/Services/PhpVersionService.php`
- Remove `getInstalledViaValet()` and `getWebVersionViaValet()` methods
- Keep native: binary probe, systemctl check, update-alternatives

---

### Phase 8: Project-Wide Valet → Supra Rename
**Estimated: 4-5 tasks**

This is the biggest single change — systematic find-replace across the entire codebase.

#### Task 8.1: Rename Controllers (Valet* → Supra*)
Rename files + class names + namespace:
- `ValetController` → `SupraController`
- `ValetSiteController` → `SupraSiteController`
- `ValetConfigController` → `SupraConfigController`
- `ValetProxyController` → `SupraProxyController`
- `ValetNgrokController` → `SupraNgrokController`
- `ValetProxyCommandController` → `SupraProxyCommandController`
- `ValetDatabaseController` → `SupraDatabaseController`
- `ValetDiagnosticsController` → `SupraDiagnosticsController`
- `ValetLogController` → `SupraLogController`
- `ValetInstallationController` → `SupraInstallationController`
- `ValetEditorController` → `SupraEditorController`

#### Task 8.2: Rename Services (Valet* → Supra*, then replace with Native)
Old services (will be deleted after Native migration):
- `ValetService` → `SupraService` (temp, then replaced by `ServerService`)
- `ValetSiteService` → `SupraSiteService` (temp, then replaced by native services)
- etc.

New Native services (already named without Valet prefix):
- `Native/ServerService`, `Native/SiteLinkService`, `Native/CertificateService`, etc.

#### Task 8.3: Rename Contracts (Valet*Interface → Supra*Interface)
- `ValetServiceInterface` → `SupraServiceInterface`
- `ValetSiteServiceInterface` → `SupraSiteServiceInterface`
- Same for all other contracts

#### Task 8.4: Rename Routes (valet.* → supra.*)
- **Modify:** `routes/web.php`
- `Route::prefix('valet')` → `Route::prefix('supra')`
- `->name('valet.')` → `->name('supra.')`
- All sub-routes: `valet.install.*` → `supra.install.*`, `valet.sites.*` → `supra.sites.*`, etc.

#### Task 8.5: Frontend Rename
- Update all route references in React/Vue components: `/valet/` → `/supra/`
- Update route names: `valet.*` → `supra.*`
- Update navigation links
- Rename `resources/js/pages/valet/` → `resources/js/pages/supra/`
- Update Inertia page references

#### Task 8.6: Config Path Migration
- **Modify:** All services referencing `~/.config/valet/` → `~/.config/supra/`
- `SupraConfigRepository` reads/writes `~/.config/supra/config.json`
- Stub files reference `~/.config/supra/` paths
- Nginx configs point to `~/.config/supra/` socket files
- Consider migration helper: if `~/.config/valet/` exists, offer to migrate

#### Task 8.7: Middleware & Providers
- **Modify:** `HandleInertiaRequests.php` — update any valet references
- **Modify:** `AppServiceProvider.php` — update service bindings
- Update any config files referencing 'valet'

#### Task 8.8: Delete old files + cleanup
After Native services are fully wired:
```
DELETE:
app/Services/ValetService.php (or SupraService temp)
app/Services/ValetSiteService.php
app/Services/ValetDatabaseService.php
app/Services/ValetProxyService.php
app/Services/ValetProxyCommandService.php
app/Services/ValetNgrokService.php
app/Services/ValetInstallationService.php
app/Contracts/ValetServiceInterface.php
app/Contracts/ValetSiteServiceInterface.php
app/Contracts/ValetDatabaseServiceInterface.php
app/Contracts/ValetProxyServiceInterface.php
app/Contracts/ValetProxyCommandServiceInterface.php
app/Contracts/ValetNgrokServiceInterface.php
app/Contracts/ValetInstallationServiceInterface.php
```

---

### Phase 9: Stubs & Assets Migration
**Estimated: 1 task**

#### Task 9.1: Copy VLP stubs into Tunnel Manager
- **Create:** `resources/stubs/valet/` directory
- Copy from VLP: `nginx.conf`, `valet.conf`, `fastcgi_params`, `fpm.conf`, `dnsmasq.conf`, `dnsmasq_options`, `networkmanager.conf`, `secure.valet.conf`, `proxy.valet.conf`, `isolated.valet.conf`, `secure.isolated.valet.conf`, `secure.proxy.valet.conf`, `openssl.conf`
- Update stub placeholders (`VALET_HOME_PATH`, `VALET_USER`, etc.) to use TM's config
- `NginxConfigManager` and other services read from `resource_path('stubs/valet/')`

---

### Phase 10: Testing & Validation
**Estimated: 2-3 tasks**

#### Task 10.1: Manual smoke test checklist
- [ ] TM starts without valet installed
- [ ] Setup wizard installs nginx config, dnsmasq, php-fpm
- [ ] Start/stop/restart services works
- [ ] Link/unlink sites works
- [ ] Park/forget paths works
- [ ] Secure/unsecure with SSL works
- [ ] Proxy create/remove works
- [ ] PHP version switching works
- [ ] Database CRUD works (via MysqlService)
- [ ] Ngrok sharing works
- [ ] Terminal commands (composer, php, artisan) work
- [ ] Diagnostics page works
- [ ] Logs page works

#### Task 10.2: Uninstall valet-linux-plus
- `composer global remove nicoverbruggen/valet-linux-plus`
- Remove valet binary
- Verify TM still works perfectly without it

#### Task 10.3: Update README and docs
- Remove all valet-linux-plus references
- Document Tunnel Manager as standalone tool
- Update requirements (no longer needs VLP)

---

## New Service Architecture (Final)

```
app/Services/Native/
├── SupraConfigRepository.php   # ~/.config/supra/config.json read/write
├── FileSystemHelper.php        # file ops wrapper
├── SystemService.php           # systemctl wrapper
├── NginxConfigManager.php      # nginx config management
├── DnsMasqService.php          # dnsmasq management
├── PhpFpmService.php           # php-fpm management
├── SiteLinkService.php         # site linking
├── SiteParkService.php         # path parking
├── CertificateService.php      # SSL/TLS certs
├── SiteIsolationService.php    # per-site PHP version
├── ServerService.php           # orchestrator (start/stop/restart)
├── ProxyService.php            # nginx proxy configs
├── CommandService.php          # composer/php/artisan
├── NgrokService.php            # ngrok tunnel
└── SetupService.php            # initial installation

app/Http/Controllers/ (renamed)
├── SupraController.php
├── SupraSiteController.php
├── SupraConfigController.php
├── SupraProxyController.php
├── SupraNgrokController.php
├── SupraProxyCommandController.php
├── SupraDatabaseController.php
├── SupraDiagnosticsController.php
├── SupraLogController.php
├── SupraInstallationController.php
└── SupraEditorController.php

app/Contracts/ (renamed)
├── SupraServiceInterface.php
├── SupraSiteServiceInterface.php
└── ...

resources/stubs/supra/          # VLP stubs (migrated & rebranded)
├── nginx.conf
├── supra.conf                  # was valet.conf
├── fastcgi_params
├── fpm.conf
├── dnsmasq.conf
├── secure.supra.conf           # was secure.valet.conf
├── proxy.supra.conf            # was proxy.valet.conf
├── isolated.supra.conf         # was isolated.valet.conf
└── ...

Config: ~/.config/supra/
├── config.json
├── Sites/              # symlinks
├── Certificates/       # SSL certs
├── Nginx/              # per-site nginx configs
├── Log/                # nginx error logs
└── Drivers/            # custom drivers
```

---

## Risks & Mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| Stub format mismatch with VLP | Sites break | Port stubs verbatim, test against existing configs |
| Sudo permission issues | Can't manage services | Reuse PhpVersionService's sudo password pattern |
| Dnsmasq setup differs across distros | DNS fails | Keep VLP's distro detection logic |
| SSL cert generation differs | HTTPS breaks | Port VLP's openssl commands exactly |
| Frontend expects specific response shapes | UI breaks | Keep same API response format from controllers |

## Decisions Made
1. **Route naming:** `valet.*` → **`supra.*`** (full rename across frontend + backend)
2. **Controller naming:** `Valet*` → **`Supra*`** (e.g., `SupraController`, `SupraSiteController`)
3. **Config path:** `~/.config/valet/` → **`~/.config/supra/`** (fresh path, no legacy VLP connection)

This means a project-wide rename: Valet → Supra branding everywhere.

---

**Total estimated tasks: ~25-30 bite-sized tasks across 10 phases**
