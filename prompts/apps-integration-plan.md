# Apps Integration Page — Implementation Plan

> Stack: Laravel 12 · NativePHP 1.3 · Inertia.js v2 · React 18 · Tailwind v4

---

## Goal

Add a dedicated `/apps` page with a card grid UI (similar to the App Integrations screenshot reference). Each card represents a developer tool (Cloudflared, PHP & Composer, MySQL, NVM, etc.). Clicking a card button navigates to its management page or triggers an install flow.

---

## UI Reference

- Title: "App Integrations" + subtitle
- Toolbar: search input + category dropdown filter + view toggle (grid/list)
- Grid: 3 columns of app cards
- Each card: colored avatar (initials), app name, description, "Connect" or "Connected" button

---

## Files to Create / Modify

| Action   | File                                              |
|----------|---------------------------------------------------|
| Modify   | `resources/js/components/app-sidebar.jsx`         |
| Modify   | `routes/web.php`                                  |
| Create   | `app/Http/Controllers/AppController.php`          |
| Create   | `resources/js/pages/apps/index.jsx`               |
| Create   | `tests/Feature/AppControllerTest.php`             |

---

## Step 1 — Sidebar Change

In `app-sidebar.jsx`:

- Remove the `AppsSection` component and `sidebarData.apps` array.
- Add a single "Apps" nav link (with `AppWindow` icon) to `navMainGroups` under the "Tunnel Manager" group, pointing to `/apps`.

```jsx
{
    title: 'Apps',
    url: '/apps',
    icon: AppWindow,
},
```

---

## Step 2 — Routes

In `routes/web.php`, inside the `auth` middleware group:

```php
Route::prefix('apps')->name('apps.')->group(function () {
    Route::get('/', [AppController::class, 'index'])->name('index');
    Route::post('/{app}/install', [AppController::class, 'install'])->name('install');
});
```

---

## Step 3 — AppController

**File:** `app/Http/Controllers/AppController.php`

### Methods

#### `index(): Response`
- Calls `$this->buildAppRegistry()` to get the static app list with runtime status.
- Returns `Inertia::render('apps/index', ['apps' => $apps])`.

#### `install(string $app): JsonResponse`
- Validates `$app` is a known key.
- Dispatches the appropriate install job (e.g. `InstallMysqlJob`).
- Returns JSON `{ status: 'queued' }`.

#### `buildAppRegistry(): array`
Returns a typed array of app definitions:

```php
[
    [
        'key'         => 'cloudflared',
        'name'        => 'Cloudflared',
        'initials'    => 'CF',
        'color'       => 'orange',
        'category'    => 'Tunnel',
        'description' => 'Run and manage Cloudflare Tunnels locally.',
        'installed'   => $this->cloudflaredService->isInstalled(),
        'url'         => '/apps/cloudflared',
    ],
    [
        'key'         => 'php',
        'name'        => 'PHP & Composer',
        'initials'    => 'PC',
        'color'       => 'indigo',
        'category'    => 'Runtime',
        'description' => 'Manage PHP versions and Composer packages.',
        'installed'   => true,
        'url'         => '/settings/php-composer',
    ],
    [
        'key'         => 'mysql',
        'name'        => 'MySQL Manager',
        'initials'    => 'MY',
        'color'       => 'blue',
        'category'    => 'Database',
        'description' => 'Create and manage local MySQL databases.',
        'installed'   => false,
        'installUrl'  => '/apps/mysql/install',
    ],
    [
        'key'         => 'nvm',
        'name'        => 'Node Version Manager',
        'initials'    => 'NV',
        'color'       => 'green',
        'category'    => 'Runtime',
        'description' => 'Install and switch between Node.js versions.',
        'installed'   => false,
        'installUrl'  => '/apps/nvm/install',
    ],
]
```

> No DB required. Installed status is detected at runtime via existing services.

---

## Step 4 — Frontend Page

**File:** `resources/js/pages/apps/index.jsx`

### Layout structure

```
AppLayout
  └── div.p-6.space-y-6
        ├── PageHeader
        │     ├── h1: "App Integrations"
        │     └── p: "Here's a list of your apps for the integration!"
        ├── Toolbar
        │     ├── Input (filter by name)
        │     ├── Select (All Apps / Tunnel / Runtime / Database)
        │     └── View toggle buttons (grid / list)
        └── Grid (grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4)
              └── AppCard × N
```

### AppCard component (inline)

```jsx
function AppCard({ app }) {
    // Colored square avatar using app.color + app.initials
    // Top-right: Connect / Connected button
    // app.name (bold)
    // app.description (muted)
    // On click: router.visit(app.url) or router.post(app.installUrl)
}
```

### State

```jsx
const [search, setSearch] = useState('')
const [category, setCategory] = useState('all')

const filtered = apps
    .filter(a => a.name.toLowerCase().includes(search.toLowerCase()))
    .filter(a => category === 'all' || a.category === category)
```

---

## Step 5 — Tests

**File:** `tests/Feature/AppControllerTest.php`

- `test_apps_index_renders_inertia_page` — GET `/apps` returns 200 + correct Inertia component
- `test_apps_index_contains_known_apps` — response props include `cloudflared`, `php`, `mysql`, `nvm`
- `test_install_returns_queued_for_valid_app` — POST `/apps/mysql/install` returns `{ status: 'queued' }`
- `test_install_returns_404_for_unknown_app` — POST `/apps/unknown/install` returns 404

---

## Avatar Color Map

| App       | Color class prefix | Hex approx |
|-----------|--------------------|------------|
| Cloudflared | orange           | #f97316    |
| PHP         | indigo           | #6366f1    |
| MySQL       | blue             | #3b82f6    |
| NVM         | green            | #22c55e    |

Use Tailwind arbitrary bg colors or a `colorMap` object in JSX.

---

## Notes

- No migration needed — app registry is static config in the controller.
- Install actions are stubs for now; actual job dispatch comes in a later phase.
- The `/apps/cloudflared` route already exists as a stub in the sidebar data — wire it up to a real page in a follow-up task.
