<?php

declare(strict_types=1);

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TunnelController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('home');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Projects CRUD
    Route::resource('projects', ProjectController::class)->except(['show']);

    // Tunnel control (JSON endpoints)
    Route::prefix('tunnels')->name('tunnels.')->group(function () {
        Route::post('/{project}/start', [TunnelController::class, 'start'])->name('start');
        Route::post('/{project}/stop', [TunnelController::class, 'stop'])->name('stop');
        Route::get('/{project}/status', [TunnelController::class, 'status'])->name('status');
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
    });
});
