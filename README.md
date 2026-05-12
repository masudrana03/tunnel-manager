# TunnelManager

A cross-platform desktop application for local development server management — built with **NativePHP**, **Laravel**, **React**, and **Inertia.js**.

Manage nginx, PHP-FPM, dnsmasq, SSL certificates, databases, sites, and tunnels from a unified visual interface. No terminal required.

---

## What It Does

- **Local Development Server** — Start/stop nginx, PHP-FPM, dnsmasq with one click
- **Site Management** — Link, park, and manage local development sites
- **SSL/TLS** — Generate and manage SSL certificates for local sites
- **PHP Version Control** — Switch global PHP versions and isolate sites to specific PHP versions
- **Database Management** — Create, manage, and import/export MySQL databases
- **Cloudflare Tunnels** — Manage cloudflared tunnels for sharing local projects
- **Proxy Services** — Create nginx proxies for external services (Docker, Node.js, etc.)
- **System Tray** — Quick access to start/stop services without opening the full UI
- **Live Logs** — View real-time logs from nginx, PHP-FPM, and dnsmasq
- **Cross-platform** — macOS, Windows, Linux

---

## Tech Stack

| Layer | Technology |
|---|---|
| Desktop shell | NativePHP (Electron) |
| Backend | Laravel 12 |
| Frontend | React 18 + Inertia.js v2 |
| Styling | Tailwind CSS v4 |
| Database | SQLite (embedded, no setup) |
| Process management | Symfony Process (systemctl, nginx, cloudflared) |
| State management | Zustand |

---

## Prerequisites

- PHP 8.2+
- Composer
- Node.js 20+ + npm/yarn
- nginx (systemd service)
- PHP-FPM (multiple versions optional)
- dnsmasq (for local DNS)
- MySQL/MariaDB (for database features)
- `cloudflared` CLI (optional, for tunnel features)
- A domain managed by Cloudflare (optional, for tunnel features)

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

**First Run Setup:**

On first launch, the app will guide you through:
1. Checking system requirements (nginx, PHP-FPM, dnsmasq, MySQL)
2. Configuring the development environment
3. Setting up configuration in `~/.config/supra/`
4. Installing nginx configuration stubs
5. Configuring DNS resolution via dnsmasq

No external dependencies required — everything is managed directly by Tunnel Manager.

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
│   ├── Site.php                 # Local development sites
│   └── TunnelSession.php        # Active tunnel sessions (PID, status, started_at)
├── Services/
│   ├── Native/
│   │   ├── ServerService.php      # nginx, PHP-FPM, dnsmasq orchestration
│   │   ├── SiteLinkService.php    # Site linking and management
│   │   ├── SiteParkService.php    # Path parking and discovery
│   │   ├── CertificateService.php # SSL/TLS certificate generation
│   │   ├── SiteIsolationService.php # Per-site PHP version management
│   │   ├── NginxConfigManager.php # nginx configuration management
│   │   ├── DnsMasqService.php     # dnsmasq DNS configuration
│   │   ├── PhpFpmService.php      # PHP-FPM service management
│   │   ├── ProxyService.php       # nginx proxy management
│   │   ├── CommandService.php     # Composer, PHP, Artisan execution
│   │   ├── NgrokService.php       # ngrok tunnel management
│   │   ├── SetupService.php       # Initial installation and setup
│   │   ├── CloudflaredService.php # Wraps Symfony Process for cloudflared commands
│   │   ├── MysqlService.php       # MySQL database management
│   │   ├── PhpVersionService.php  # Global PHP version switching
│   │   └── ComposerService.php    # Composer version management
│   └── Native/
│       └── FileSystemHelper.php    # File operations wrapper
├── Http/Controllers/
│   ├── ProjectController.php      # CRUD for projects
│   ├── TunnelController.php       # Start / stop / status tunnel operations
│   ├── ServerController.php       # nginx, PHP-FPM, dnsmasq control
│   ├── SiteController.php         # Site management (link, park, SSL, PHP)
│   ├── ProxyController.php        # Proxy management
│   ├── MysqlController.php        # MySQL database management
│   └── SetupController.php        # Installation and configuration
├── Jobs/
│   └── MonitorTunnelJob.php       # Watches tunnel process health, updates status
├── Events/
│   └── TunnelStatusChanged.php    # Broadcasts status updates to UI
resources/
├── js/
│   ├── Pages/
│   │   ├── Dashboard.jsx           # Main dashboard with service status
│   │   ├── Projects/
│   │   │   ├── Create.jsx
│   │   │   └── Edit.jsx
│   │   ├── Sites/
│   │   │   ├── index.jsx           # Site management
│   │   │   ├── proxies.jsx         # Proxy management
│   │   │   ├── logs.jsx            # Log viewer
│   │   │   ├── config.jsx          # Domain/port configuration
│   │   │   ├── share.jsx           # Ngrok sharing
│   │   │   └── terminal.jsx        # Command execution
│   │   ├── MySQL/
│   │   │   ├── overview.jsx        # MySQL overview
│   │   │   ├── databases.jsx       # Database management
│   │   │   ├── tables.jsx          # Table browser
│   │   │   ├── users.jsx           # User management
│   │   │   └── query.jsx           # SQL query runner
│   │   └── Settings/
│   │       └── php-composer.jsx    # PHP & Composer management
│   ├── Components/
│   │   ├── ProjectCard.jsx         # Individual project with start/stop button
│   │   ├── StatusBadge.jsx         # Running / Stopped / Error indicator
│   │   ├── TunnelLog.jsx           # Scrollable log output
│   │   └── ServiceCard.jsx         # Service status indicator
│   └── DataStores/
│       ├── TunnelStore.js          # Zustand store for tunnel state
│       └── ServiceStore.js         # Zustand store for service status
database/
├── migrations/
│   ├── create_projects_table.php
│   ├── create_sites_table.php
│   ├── create_tunnel_sessions_table.php
│   └── create_mysql_connections_table.php
└── seeders/
    └── DatabaseSeeder.php

Configuration: ~/.config/supra/
├── config.json                    # Main configuration
├── Sites/                         # Site symlinks
├── Certificates/                  # SSL certificates
├── Nginx/                         # Per-site nginx configs
└── Log/                           # Service logs
```

---

## Core Features

### Local Development Server Management
- **Service Control** — Start, stop, restart nginx, PHP-FPM, dnsmasq
- **Service Status** — Real-time monitoring of all services
- **Log Streaming** — View live logs from nginx, PHP-FPM, and dnsmasq
- **Diagnostics** — Health checks and troubleshooting tools

### Site Management
- **Link Sites** — Create named sites linked to specific directories
- **Park Paths** — Register directories for auto-serving subdirectories
- **SSL/TLS** — Generate and manage HTTPS certificates for local sites
- **PHP Isolation** — Assign specific PHP versions per site
- **Site Actions** — Open in browser, open in editor, copy URL

### Database Management
- **MySQL Control** — Start, stop, restart MySQL service
- **Database CRUD** — Create, drop, export, import databases
- **Table Management** — Browse tables and run queries
- **User Management** — Manage MySQL users and permissions
- **Query Runner** — Execute SQL queries with results viewer

### Proxy Management
- **Create Proxies** — Route domains to external services (Docker, Node.js, etc.)
- **Proxy SSL** — Secure proxies with SSL certificates
- **Proxy Configuration** — Full nginx proxy configuration control

### Cloudflare Tunnels
- **Tunnel Management** — Start, stop, and monitor cloudflared tunnels
- **Persistent Domains** — Configure once, use forever
- **Tunnel Logs** — View real-time tunnel logs
- **Ngrok Integration** — Alternative tunneling via ngrok

### Developer Tools
- **Terminal** — Execute Composer, PHP, and Artisan commands
- **Editor Integration** — Open projects in VS Code, PHPStorm, Sublime, Atom
- **PHP Version Control** — Switch global PHP versions easily
- **Composer Management** — Manage Composer version and global packages

### System Tray
- **Quick Access** — Start/stop services without opening the app
- **Status Indicator** — Visual indication of running services
- **Project List** — Quick access to your projects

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

### sites
| Column | Type | Description |
|---|---|---|
| id | bigint | Primary key |
| name | string | Site name (`myapp.test`) |
| path | string | Full filesystem path |
| type | enum | `linked\|parked` |
| php_version | string nullable | Per-site PHP version (if isolated) |
| secured | boolean | Has TLS certificate |
| proxy_url | string nullable | If proxied service |
| created_at / updated_at | timestamps | |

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

### mysql_connections
| Column | Type | Description |
|---|---|---|
| id | bigint | Primary key |
| name | string | Connection name |
| host | string | Database host |
| port | integer | Database port |
| username | string | Database username |
| password | encrypted | Encrypted password |
| created_at / updated_at | timestamps | |

---

## Key Service Methods

### ServerService — Service Orchestration

```php
// Start all services (nginx, php-fpm, dnsmasq)
public function start(): void

// Stop all services
public function stop(): void

// Restart all services
public function restart(): void

// Get status of all services
public function getServiceStatus(): array

// Get logs for a specific service
public function getLogs(string $service): string

// Run diagnostics
public function runDiagnostics(): array
```

### SiteLinkService — Site Management

```php
// Link a directory to a domain
public function link(string $path, string $name): void

// Unlink a site
public function unlink(string $name): void

// List all linked sites
public function links(): array

// Get site details
public function getSite(string $name): ?array
```

### CertificateService — SSL/TLS

```php
// Secure a site with SSL
public function secureSite(string $site): void

// Remove SSL from a site
public function unsecureSite(string $site): void

// Check if site is secured
public function isSecured(string $site): bool

// Create certificate authority
public function createCA(): void
```

### SiteIsolationService — PHP Version Control

```php
// Isolate site to specific PHP version
public function isolate(string $site, string $phpVersion): void

// Remove isolation (use global PHP)
public function unisolate(string $site): void

// Get isolated version for a site
public function getIsolatedVersion(string $site): ?string
```

### ProxyService — nginx Proxies

```php
// Create a proxy
public function proxy(string $name, string $url): void

// Remove a proxy
public function unproxy(string $name): void

// List all proxies
public function listProxies(): array
```

### MysqlService — Database Management

```php
// List all databases
public function listDatabases(): array

// Create a database
public function createDatabase(string $name): void

// Drop a database
public function dropDatabase(string $name): void

// Export database
public function exportDatabase(string $name): string

// Import database
public function importDatabase(string $filePath, ?string $databaseName = null): void

// Run SQL query
public function query(string $sql): array
```

### CloudflaredService — Tunnel Management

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
NATIVEPHP_APP_ID=com.tunnelmanager.app
NATIVEPHP_APP_VERSION=1.0.0

# Configuration paths (default: ~/.config/supra/)
SUPRA_CONFIG_PATH=/home/user/.config/supra/
SUPRA_SITE_PATH=/home/user/.config/supra/Sites/
SUPRA_CERT_PATH=/home/user/.config/supra/Certificates/
SUPRA_NGINX_PATH=/home/user/.config/supra/Nginx/
SUPRA_LOG_PATH=/home/user/.config/supra/Log/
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
