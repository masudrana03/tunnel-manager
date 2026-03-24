<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\CloudflaredServiceInterface;
use App\Services\CloudflaredService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(CloudflaredServiceInterface::class, CloudflaredService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        File::ensureDirectoryExists(storage_path('app/logs'));
    }
}
