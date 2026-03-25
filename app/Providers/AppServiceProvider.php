<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\CloudflaredServiceInterface;
use App\Contracts\PhpVersionServiceInterface;
use App\Contracts\ValetProxyServiceInterface;
use App\Contracts\ValetServiceInterface;
use App\Contracts\ValetSiteServiceInterface;
use App\Services\CloudflaredService;
use App\Services\PhpVersionService;
use App\Services\ValetProxyService;
use App\Services\ValetService;
use App\Services\ValetSiteService;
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
        $this->app->singleton(PhpVersionServiceInterface::class, PhpVersionService::class);
        $this->app->singleton(ValetServiceInterface::class, ValetService::class);
        $this->app->singleton(ValetSiteServiceInterface::class, ValetSiteService::class);
        $this->app->singleton(ValetProxyServiceInterface::class, ValetProxyService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        File::ensureDirectoryExists(storage_path('app/logs'));
    }
}
