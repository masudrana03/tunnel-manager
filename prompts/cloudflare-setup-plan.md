# Cloudflare Setup Automation — Feature Plan

> Goal: User শুধু domain add করবে Cloudflare-এ। বাকি সব TunnelManager করবে।

---

## User Journey

```plaintext
App first open
    │
    ▼
Setup Wizard চালু হবে
    │
    ├── Step 1: cloudflared installed?
    │       না → auto install করো
    │       হ্যাঁ → next
    │
    ├── Step 2: Login করা আছে?
    │       না → browser খুলবে → user authorize করবে → cert.pem save হবে
    │       হ্যাঁ → next
    │
    ├── Step 3: Tunnel আছে?
    │       না → form: tunnel label + domain input
    │              → tunnel create → dns route set → config.yml তৈরি
    │       হ্যাঁ → existing tunnel select করো
    │
    └── Step 4: Done! → Dashboard-এ redirect
```

---

## Database

### `tunnel_configs` table (নতুন migration)

| column | type | notes |
| --- | --- | --- |
| id | bigint PK | |
| label | string | e.g. "Client Demo" |
| domain | string | e.g. `demo.mysite.com` |
| tunnel_uuid | string | cloudflared tunnel UUID |
| credentials_path | string | `~/.cloudflared/<uuid>.json` path |
| active_project_id | FK → projects nullable | এখন কোন project চলছে |
| is_active | boolean | tunnel process চলছে কিনা |
| pid | unsignedInt nullable | cloudflared process PID |
| created_at / updated_at | timestamps | |

### `app_settings` table

| key | value example | notes |
| --- | --- | --- |
| `cloudflared_path` | `/usr/bin/cloudflared` | binary location |
| `cloudflared_config_dir` | `~/.cloudflared` | config folder |
| `setup_complete` | `true` | wizard done কিনা |
| `cloudflared_logged_in` | `true` | cert.pem আছে কিনা |

---

## Phase A — cloudflared Detection & Install

### Backend

- [ ] `CloudflaredService::isInstalled(): bool`
  - `which cloudflared` command run করবে
  - binary path return করবে

- [ ] `CloudflaredService::install(): void`
  - Linux: `.deb` download + `dpkg -i` run করবে
  - macOS: `brew install cloudflare/cloudflare/cloudflared`
  - Windows: `.msi` download + install
  - install শেষে `app_settings`-এ `cloudflared_path` save করবে

- [ ] `CloudflaredService::getVersion(): string`
  - `cloudflared --version` run করবে

- [ ] `SetupController@checkInstall: JsonResponse`
  - installed কিনা, version কত return করবে

- [ ] `SetupController@install: JsonResponse`
  - install trigger করবে, progress stream করবে

### Frontend

- [ ] `Setup/Step1Install.jsx`
  - installed হলে: version দেখাবে + green checkmark + "Next" button
  - না হলে: "cloudflared পাওয়া যায়নি" + "Install করো" button
  - install চলাকালীন: progress bar / spinner
  - install শেষে: success message + auto next

---

## Phase B — Cloudflare Login

### Backend

- [ ] `CloudflaredService::isLoggedIn(): bool`
  - `~/.cloudflared/cert.pem` file আছে কিনা check করবে

- [ ] `CloudflaredService::login(): void`
  - `cloudflared tunnel login` run করবে
  - NativePHP `Shell::open()` দিয়ে browser খুলবে
  - cert.pem তৈরি হওয়া পর্যন্ত poll করবে (প্রতি 2s)
  - `app_settings`-এ `cloudflared_logged_in = true` save করবে

- [ ] `SetupController@checkLogin: JsonResponse`
- [ ] `SetupController@login: JsonResponse`

### Frontend

- [ ] `Setup/Step2Login.jsx`
  - logged in থাকলে: "Already logged in" + "Next" button
  - না থাকলে: "Login to Cloudflare" button
  - login চলাকালীন: "Browser খুলছে... অপেক্ষা করো" + spinner
  - cert.pem detect হলে: "Login সফল!" + auto next

---

## Phase C — Tunnel Create & DNS Setup

### Backend

- [ ] `CloudflaredService::listTunnels(): array`
  - `cloudflared tunnel list --output json` run করবে
  - parse করে array return করবে

- [ ] `CloudflaredService::createTunnel(string $name): string`
  - `cloudflared tunnel create {name}` run করবে
  - UUID return করবে
  - credentials path save করবে

- [ ] `CloudflaredService::routeDns(string $tunnelName, string $domain): void`
  - `cloudflared tunnel route dns {tunnel} {domain}` run করবে

- [ ] `CloudflaredService::writeConfig(TunnelConfig $config): void`
  - `~/.cloudflared/config.yml` তৈরি/update করবে
  - active project-এর `httpHostHeader` লিখবে

- [ ] `SetupController@listTunnels: JsonResponse`
- [ ] `SetupController@createTunnel(StoreTunnelRequest $request): JsonResponse`
  - tunnel create + dns route + config write — একসাথে

- [ ] `StoreTunnelRequest` — validate: `label`, `domain`, `tunnel_name`

### Frontend

- [ ] `Setup/Step3Tunnel.jsx`
  - existing tunnels list দেখাবে (select করার option)
  - অথবা "নতুন Tunnel তৈরি করো" form:
    - Label input (e.g. "Client Demo")
    - Domain input (e.g. `demo.mysite.com`)
    - Tunnel name input (e.g. `my-tunnel`)
  - Submit করলে:
    1. tunnel create progress দেখাবে
    2. DNS route progress দেখাবে
    3. config.yml লেখা হবে
    4. সব শেষে "সফল!" + Dashboard redirect

---

## Phase D — Project Switch (Single Domain)

### Backend

- [ ] `CloudflaredService::switchProject(TunnelConfig $config, Project $project): void`
  - `config.yml`-এ `httpHostHeader` update করবে নতুন project-এর `valet_site` দিয়ে
  - tunnel process restart করবে

- [ ] `TunnelController@switch(TunnelConfig $config, Project $project): JsonResponse`
  - switch + restart trigger করবে
  - `tunnel_configs.active_project_id` update করবে

### Frontend

- [ ] `Tunnels/Switcher.jsx`
  - active domain দেখাবে (e.g. `demo.mysite.com`)
  - dropdown: সব projects list
  - select করলে → loading → "domain.com এখন project-b দেখাচ্ছে"
  - current active project highlight করবে

---

## Phase E — Tunnel Start / Stop

### Backend

- [ ] `CloudflaredService::startTunnel(TunnelConfig $config): int`
  - `cloudflared tunnel run {tunnel-name}` Symfony Process দিয়ে run করবে
  - PID return করবে
  - `tunnel_configs.pid` + `is_active = true` save করবে

- [ ] `CloudflaredService::stopTunnel(TunnelConfig $config): void`
  - PID kill করবে
  - `is_active = false`, `pid = null` update করবে

- [ ] `WatchdogJob` (every 10s)
  - সব active tunnel-এর PID check করবে
  - crashed হলে `is_active = false` mark করবে
  - NativePHP Notification পাঠাবে

### Frontend

- [ ] Start / Stop button `TunnelConfigs/Index.jsx`-এ
- [ ] Status badge — Running (green) / Stopped (grey) / Error (red)
- [ ] `useStatusPoller` hook — 5s interval-এ status refresh

---

## Setup Wizard UI Flow

```plaintext
┌─────────────────────────────────────┐
│  TunnelManager Setup               │
│                                     │
│  ● Step 1  cloudflared Install  ✓  │
│  ● Step 2  Cloudflare Login     ✓  │
│  ● Step 3  Tunnel Setup         ←  │
│  ○ Step 4  Done                    │
│                                     │
│  ┌───────────────────────────────┐  │
│  │ Tunnel Name:  [my-tunnel    ] │  │
│  │ Domain:       [demo.site.com] │  │
│  │ Label:        [Client Demo  ] │  │
│  └───────────────────────────────┘  │
│                                     │
│         [Create Tunnel →]           │
└─────────────────────────────────────┘
```

---

## File Structure

```plaintext
app/
├── Services/
│   └── CloudflaredService.php      ← সব cloudflared CLI wrapping
├── Actions/
│   ├── CreateTunnelAction.php      ← create + dns + config একসাথে
│   └── SwitchProjectAction.php     ← config update + restart
├── Controllers/
│   ├── SetupController.php         ← wizard steps
│   └── TunnelController.php        ← start/stop/switch
├── Http/Requests/
│   └── StoreTunnelRequest.php
├── Jobs/
│   └── WatchdogJob.php
└── Models/
    └── TunnelConfig.php

resources/js/Pages/
├── Setup/
│   ├── Step1Install.jsx
│   ├── Step2Login.jsx
│   ├── Step3Tunnel.jsx
│   └── Done.jsx
└── Tunnels/
    ├── Index.jsx
    └── Switcher.jsx
```

---

## Build Order

| # | কাজ | Phase |
| --- | --- | --- |
| 1 | Migration: `tunnel_configs`, `app_settings` | A |
| 2 | `TunnelConfig` model | A |
| 3 | `CloudflaredService` — isInstalled, install, getVersion | A |
| 4 | `SetupController` — checkInstall, install | A |
| 5 | `Setup/Step1Install.jsx` | A |
| 6 | `CloudflaredService` — isLoggedIn, login | B |
| 7 | `SetupController` — checkLogin, login | B |
| 8 | `Setup/Step2Login.jsx` | B |
| 9 | `CloudflaredService` — listTunnels, createTunnel, routeDns, writeConfig | C |
| 10 | `CreateTunnelAction` | C |
| 11 | `SetupController` — listTunnels, createTunnel | C |
| 12 | `Setup/Step3Tunnel.jsx` | C |
| 13 | `CloudflaredService` — startTunnel, stopTunnel | E |
| 14 | `TunnelController` — start, stop, status | E |
| 15 | `WatchdogJob` | E |
| 16 | `SwitchProjectAction` + `CloudflaredService::switchProject` | D |
| 17 | `TunnelController@switch` | D |
| 18 | `Tunnels/Switcher.jsx` | D |
| 19 | `Tunnels/Index.jsx` — full management UI | E |
