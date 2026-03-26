<?php

declare(strict_types=1);

use App\Http\Controllers\AppController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\GitController;
use App\Http\Controllers\GitProfileController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\MysqlController;
use App\Http\Controllers\MysqlDatabaseController;
use App\Http\Controllers\MysqlExportController;
use App\Http\Controllers\MysqlQueryController;
use App\Http\Controllers\MysqlUserController;
use App\Http\Controllers\NodeController;
use App\Http\Controllers\NodeInstallationController;
use App\Http\Controllers\NodePackageController;
use App\Http\Controllers\NodeVersionController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\SystemSettingsController;
use App\Http\Controllers\TunnelConfigController;
use App\Http\Controllers\TunnelController;
use App\Http\Controllers\ValetConfigController;
use App\Http\Controllers\ValetController;
use App\Http\Controllers\ValetDatabaseController;
use App\Http\Controllers\ValetDiagnosticsController;
use App\Http\Controllers\ValetEditorController;
use App\Http\Controllers\ValetInstallationController;
use App\Http\Controllers\ValetLogController;
use App\Http\Controllers\ValetNgrokController;
use App\Http\Controllers\ValetProxyCommandController;
use App\Http\Controllers\ValetProxyController;
use App\Http\Controllers\ValetSiteController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('home');
});

Route::middleware(['auth'])->group(function () {
    // Main app routes — setup status is shared via Inertia props
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Projects CRUD
    Route::resource('projects', ProjectController::class)->except(['show']);

    // Per-project ad-hoc tunnel control (JSON endpoints)
    Route::prefix('tunnels')->name('tunnels.')->group(function () {
        Route::post('/{project}/start', [TunnelController::class, 'start'])->name('start');
        Route::post('/{project}/stop', [TunnelController::class, 'stop'])->name('stop');
        Route::get('/{project}/status', [TunnelController::class, 'status'])->name('status');
    });

    // Named tunnel configs management
    Route::prefix('tunnel-configs')->name('tunnel-configs.')->group(function () {
        Route::get('/', [TunnelConfigController::class, 'index'])->name('index');
        Route::post('/{config}/start', [TunnelConfigController::class, 'start'])->name('start');
        Route::post('/{config}/stop', [TunnelConfigController::class, 'stop'])->name('stop');
        Route::post('/{config}/switch/{project}', [TunnelConfigController::class, 'switch'])->name('switch');
    });

    // Live logs
    Route::get('/logs', [LogController::class, 'index'])->name('logs.index');
    Route::get('/logs/stream/{project}', [LogController::class, 'stream'])->name('logs.stream');

    // Error demo pages (for sidebar navigation)
    Route::prefix('errors')->name('errors.')->group(function () {
        Route::get('/401', fn () => Inertia::render('errors/401'))->name('401');
        Route::get('/403', fn () => Inertia::render('errors/403'))->name('403');
        Route::get('/404', fn () => Inertia::render('errors/404'))->name('404');
        Route::get('/500', fn () => Inertia::render('errors/500'))->name('500');
        Route::get('/503', fn () => Inertia::render('errors/503'))->name('503');
    });

    // Apps
    Route::prefix('apps')->name('apps.')->group(function () {
        Route::get('/', [AppController::class, 'index'])->name('index');
        Route::get('/php', [AppController::class, 'php'])->name('php');
        Route::post('/{app}/install', [AppController::class, 'install'])->name('install');
    });

    // Valet
    Route::prefix('valet')->name('valet.')->group(function () {
        // Installation
        Route::prefix('install')->name('install.')->group(function () {
            Route::get('/', [ValetInstallationController::class, 'index'])->name('index');
            Route::post('/install', [ValetInstallationController::class, 'install'])->name('do');
            Route::post('/uninstall', [ValetInstallationController::class, 'uninstall'])->name('uninstall');
            Route::post('/reinstall', [ValetInstallationController::class, 'reinstall'])->name('reinstall');
            Route::get('/requirements', [ValetInstallationController::class, 'checkRequirements'])->name('requirements');
        });

        Route::get('/', [ValetController::class, 'dashboard'])->name('dashboard');
        Route::get('/status', [ValetController::class, 'status'])->name('status');
        Route::post('/start', [ValetController::class, 'start'])->name('start');
        Route::post('/stop', [ValetController::class, 'stop'])->name('stop');
        Route::post('/restart', [ValetController::class, 'restart'])->name('restart');
        Route::get('/driver-info', [ValetController::class, 'driverInfo'])->name('driver-info');
        Route::post('/update', [ValetController::class, 'update'])->name('update');
        Route::get('/check-update', [ValetController::class, 'checkUpdate'])->name('check-update');

        // Site management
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

        // Proxies
        Route::get('/proxies', [ValetProxyController::class, 'index'])->name('proxies.index');
        Route::get('/proxies/data', [ValetProxyController::class, 'data'])->name('proxies.data');
        Route::post('/proxies/proxy', [ValetProxyController::class, 'proxy'])->name('proxies.proxy');
        Route::post('/proxies/unproxy', [ValetProxyController::class, 'unproxy'])->name('proxies.unproxy');
        Route::post('/proxies/secure', [ValetProxyController::class, 'secure'])->name('proxies.secure');
        Route::post('/proxies/unsecure', [ValetProxyController::class, 'unsecure'])->name('proxies.unsecure');

        // Logs
        Route::get('/logs', [ValetLogController::class, 'index'])->name('logs.index');
        Route::get('/logs/get', [ValetLogController::class, 'getLogs'])->name('logs.get');
        Route::get('/logs/stream', [ValetLogController::class, 'streamLogs'])->name('logs.stream');

        // Diagnostics
        Route::get('/diagnostics', [ValetDiagnosticsController::class, 'index'])->name('diagnostics.index');
        Route::get('/diagnostics/run', [ValetDiagnosticsController::class, 'run'])->name('diagnostics.run');

        // Editor integration
        Route::prefix('editor')->name('editor.')->group(function () {
            Route::get('/', [ValetEditorController::class, 'editors'])->name('index');
            Route::post('/open', [ValetEditorController::class, 'open'])->name('open');
            Route::post('/default', [ValetEditorController::class, 'setDefault'])->name('set-default');
        });

        // Configuration
        Route::prefix('config')->name('config.')->group(function () {
            Route::get('/', [ValetConfigController::class, 'index'])->name('index');
            Route::post('/domain', [ValetConfigController::class, 'updateDomain'])->name('domain');
            Route::post('/port', [ValetConfigController::class, 'updatePort'])->name('port');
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

        // Phase 8: Database Management
        Route::prefix('database')->name('database.')->group(function () {
            Route::get('/', [ValetDatabaseController::class, 'index'])->name('index');
            Route::post('/create', [ValetDatabaseController::class, 'create'])->name('create');
            Route::post('/drop', [ValetDatabaseController::class, 'drop'])->name('drop');
            Route::get('/export/{name}', [ValetDatabaseController::class, 'export'])->name('export');
            Route::post('/import', [ValetDatabaseController::class, 'import'])->name('import');
            Route::post('/reset', [ValetDatabaseController::class, 'reset'])->name('reset');
        });
    });

    // Settings pages
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::redirect('/', '/settings/profile');

        Route::get('/profile', fn () => Inertia::render('settings/profile'))->name('profile');
        Route::get('/password', fn () => Inertia::render('settings/password'))->name('password');
        Route::get('/account', fn () => Inertia::render('settings/account'))->name('account');
        Route::get('/appearance', fn () => Inertia::render('settings/appearance'))->name('appearance');
        Route::get('/notifications', fn () => Inertia::render('settings/notifications'))->name('notifications');
        Route::get('/display', fn () => Inertia::render('settings/display'))->name('display');

        Route::get('/two-factor', function (Request $request) {
            $user = $request->user();

            if ($user === null) {
                abort(401);
            }

            $twoFactorEnabled = ! is_null($user->two_factor_confirmed_at);
            $twoFactorPending = ! is_null($user->two_factor_secret) && ! $twoFactorEnabled;

            return Inertia::render('settings/two-factor', [
                'twoFactorEnabled' => $twoFactorEnabled,
                'twoFactorPending' => $twoFactorPending,
                'qrCode' => $twoFactorPending ? $user->twoFactorQrCodeSvg() : null,
                'secretKey' => $twoFactorPending ? decrypt($user->two_factor_secret) : null,
                'recoveryCodes' => $twoFactorEnabled ? $user->recoveryCodes() : [],
            ]);
        })->name('two-factor');

        // System settings (sudo password)
        Route::get('/system', [SystemSettingsController::class, 'systemSettings'])->name('system');
        Route::post('/system/sudo-password', [SystemSettingsController::class, 'saveSudoPassword'])->name('system.sudo-password');

    });

    // PHP & Composer standalone
    Route::prefix('php')->name('php.')->group(function () {
        Route::get('/', [SystemSettingsController::class, 'phpComposer'])->name('index');
        Route::get('/status', [SystemSettingsController::class, 'status'])->name('status');
        Route::post('/switch', [SystemSettingsController::class, 'switchPhp'])->name('switch');
        Route::get('/install', [SystemSettingsController::class, 'composerInstall'])->name('install');
        Route::post('/remove', [SystemSettingsController::class, 'composerRemove'])->name('remove');
        Route::get('/reinstall', [SystemSettingsController::class, 'composerReinstall'])->name('reinstall');
        Route::get('/packages', [SystemSettingsController::class, 'composerPackages'])->name('packages');
    });

    // MySQL Manager
    Route::prefix('mysql')->name('mysql.')->group(function () {
        Route::get('/', [MysqlController::class, 'index'])->name('index');
        Route::post('/service/start', [MysqlController::class, 'startService'])->name('service.start');
        Route::post('/service/stop', [MysqlController::class, 'stopService'])->name('service.stop');
        Route::post('/service/restart', [MysqlController::class, 'restartService'])->name('service.restart');
        Route::get('/settings', [MysqlController::class, 'settings'])->name('settings');
        Route::put('/settings', [MysqlController::class, 'updateSettings'])->name('settings.update');
        Route::post('/settings/test', [MysqlController::class, 'testConnection'])->name('settings.test');

        Route::get('/databases', [MysqlDatabaseController::class, 'index'])->name('databases.index');
        Route::post('/databases', [MysqlDatabaseController::class, 'store'])->name('databases.store');
        Route::delete('/databases/{name}', [MysqlDatabaseController::class, 'destroy'])->name('databases.destroy');
        Route::get('/databases/{database}/tables', [MysqlDatabaseController::class, 'tables'])->name('databases.tables');

        Route::get('/users', [MysqlUserController::class, 'index'])->name('users.index');
        Route::post('/users', [MysqlUserController::class, 'store'])->name('users.store');
        Route::delete('/users/{username}/{host}', [MysqlUserController::class, 'destroy'])->name('users.destroy');
        Route::get('/users/{username}/{host}/grants', [MysqlUserController::class, 'grants'])->name('users.grants');
        Route::post('/users/{username}/{host}/grant', [MysqlUserController::class, 'grant'])->name('users.grant');
        Route::post('/users/{username}/{host}/revoke', [MysqlUserController::class, 'revoke'])->name('users.revoke');

        Route::get('/query', [MysqlQueryController::class, 'index'])->name('query.index');
        Route::post('/query', [MysqlQueryController::class, 'run'])->name('query.run');

        Route::get('/import-export', [MysqlExportController::class, 'index'])->name('importexport.index');
        Route::get('/export/{name}', [MysqlExportController::class, 'export'])->name('export');
        Route::post('/import', [MysqlExportController::class, 'import'])->name('import');
    });

    // Git Manager
    Route::prefix('git')->name('git.')->group(function () {
        Route::get('/', [GitController::class, 'index'])->name('index');
        Route::post('/install', [GitController::class, 'install'])->name('install');
        Route::post('/config', [GitController::class, 'updateConfig'])->name('config.update');
        Route::post('/ssh-key/generate', [GitController::class, 'generateSshKey'])->name('ssh-key.generate');
        Route::get('/ssh-key/public', [GitController::class, 'getSshPublicKey'])->name('ssh-key.public');
        Route::post('/ssh/test', [GitController::class, 'testSshConnection'])->name('ssh.test');
        Route::post('/scan', [GitController::class, 'scanRepositories'])->name('scan');
        Route::post('/clone', [GitController::class, 'cloneRepository'])->name('clone');
        Route::get('/status', [GitController::class, 'repositoryStatus'])->name('status');

        Route::get('/profiles', [GitProfileController::class, 'index'])->name('profiles.index');
        Route::post('/profiles', [GitProfileController::class, 'store'])->name('profiles.store');
        Route::put('/profiles/{id}', [GitProfileController::class, 'update'])->name('profiles.update');
        Route::delete('/profiles/{id}', [GitProfileController::class, 'destroy'])->name('profiles.destroy');
        Route::post('/profiles/{id}/activate', [GitProfileController::class, 'activate'])->name('profiles.activate');
    });

    // Node Manager
    Route::prefix('node')->name('node.')->group(function () {
        Route::get('/', [NodeController::class, 'index'])->name('index');
        Route::get('/settings', [NodeController::class, 'settings'])->name('settings');
        Route::post('/settings', [NodeController::class, 'updateSettings'])->name('settings.update');

        Route::get('/install', [NodeInstallationController::class, 'index'])->name('install.index');
        Route::post('/install/nvm', [NodeInstallationController::class, 'installNvm'])->name('install.nvm');

        Route::get('/versions', [NodeVersionController::class, 'index'])->name('versions.index');
        Route::post('/versions', [NodeVersionController::class, 'install'])->name('versions.install');
        Route::post('/versions/default', [NodeVersionController::class, 'setDefault'])->name('versions.default');
        Route::delete('/versions/{version}', [NodeVersionController::class, 'destroy'])->name('versions.destroy');

        Route::get('/packages', [NodePackageController::class, 'index'])->name('packages.index');
        Route::post('/packages', [NodePackageController::class, 'store'])->name('packages.store');
        Route::delete('/packages/{package}', [NodePackageController::class, 'destroy'])->name('packages.destroy')->where('package', '.+');
    });

    // File Manager
    Route::prefix('files')->name('files.')->group(function () {
        Route::get('/', [FileController::class, 'index'])->name('index');
        Route::get('/browse', [FileController::class, 'browse'])->name('browse');
        Route::post('/organize', [FileController::class, 'organize'])->name('organize');
        Route::post('/create-folder', [FileController::class, 'createFolder'])->name('create-folder');
        Route::post('/move', [FileController::class, 'move'])->name('move');
        Route::post('/copy', [FileController::class, 'copy'])->name('copy');
        Route::delete('/delete', [FileController::class, 'delete'])->name('delete');
    });

    // Media Gallery
    Route::prefix('media')->name('media.')->group(function () {
        Route::get('/', [MediaController::class, 'index'])->name('index');
        Route::post('/scan', [MediaController::class, 'scan'])->name('scan');
        Route::get('/search', [MediaController::class, 'search'])->name('search');
        Route::get('/thumbnail', [MediaController::class, 'thumbnail'])->name('thumbnail');
        Route::get('/serve', [MediaController::class, 'serve'])->name('serve');
        Route::get('/view', [MediaController::class, 'view'])->name('view');
        Route::post('/refresh-cache', [MediaController::class, 'refreshCache'])->name('refresh-cache');
    });

    // Setup wizard routes — accessible separately, no blocking middleware
    Route::prefix('setup')->name('setup.')->group(function () {
        Route::get('/', [SetupController::class, 'index'])->name('index');
        Route::get('/step1', [SetupController::class, 'step1'])->name('step1');
        Route::get('/install/stream', [SetupController::class, 'installStream'])->name('install.stream');
        Route::get('/step2', [SetupController::class, 'step2'])->name('step2');
        Route::post('/login', [SetupController::class, 'loginStart'])->name('login');
        Route::get('/login/check', [SetupController::class, 'loginCheck'])->name('login.check');
        Route::get('/login/url', [SetupController::class, 'loginUrl'])->name('login.url');
        Route::get('/status', [SetupController::class, 'status'])->name('status');
        Route::get('/step3', [SetupController::class, 'step3'])->name('step3');
        Route::post('/tunnel', [SetupController::class, 'createTunnel'])->name('tunnel.create');
        Route::post('/tunnel/select', [SetupController::class, 'selectTunnel'])->name('tunnel.select');
        Route::get('/done', [SetupController::class, 'done'])->name('done');
    });
});
