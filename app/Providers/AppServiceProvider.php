<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\CloudflaredServiceInterface;
use App\Contracts\FileServiceInterface;
use App\Contracts\GitServiceInterface;
use App\Contracts\MediaServiceInterface;
use App\Contracts\MysqlServiceInterface;
use App\Contracts\NodeServiceInterface;
use App\Contracts\PhpVersionServiceInterface;
use App\Contracts\ValetDatabaseServiceInterface;
use App\Contracts\ValetEditorServiceInterface;
use App\Contracts\ValetInstallationServiceInterface;
use App\Contracts\ValetNgrokServiceInterface;
use App\Contracts\ValetProxyCommandServiceInterface;
use App\Contracts\ValetProxyServiceInterface;
use App\Contracts\ValetServiceInterface;
use App\Contracts\ValetSiteServiceInterface;
use App\Services\CloudflaredService;
use App\Services\FileService;
use App\Services\GitService;
use App\Services\MediaService;
use App\Services\MysqlService;
use App\Services\NodeService;
use App\Services\PhpVersionService;
use App\Services\ValetDatabaseService;
use App\Services\ValetEditorService;
use App\Services\ValetInstallationService;
use App\Services\ValetNgrokService;
use App\Services\ValetProxyCommandService;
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
        $this->app->singleton(GitServiceInterface::class, GitService::class);
        $this->app->singleton(PhpVersionServiceInterface::class, PhpVersionService::class);
        $this->app->singleton(ValetEditorServiceInterface::class, ValetEditorService::class);
        $this->app->singleton(ValetInstallationServiceInterface::class, ValetInstallationService::class);
        $this->app->singleton(ValetServiceInterface::class, ValetService::class);
        $this->app->singleton(ValetSiteServiceInterface::class, ValetSiteService::class);
        $this->app->singleton(ValetProxyServiceInterface::class, ValetProxyService::class);
        $this->app->singleton(ValetDatabaseServiceInterface::class, ValetDatabaseService::class);
        $this->app->singleton(ValetNgrokServiceInterface::class, ValetNgrokService::class);
        $this->app->singleton(ValetProxyCommandServiceInterface::class, ValetProxyCommandService::class);
        $this->app->singleton(MysqlServiceInterface::class, MysqlService::class);
        $this->app->singleton(NodeServiceInterface::class, NodeService::class);
        $this->app->singleton(FileServiceInterface::class, FileService::class);
        $this->app->singleton(MediaServiceInterface::class, MediaService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        File::ensureDirectoryExists(storage_path('app/logs'));
    }
}
