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
use App\Contracts\SupraEditorServiceInterface;
use App\Contracts\SupraInstallationServiceInterface;
use App\Contracts\SupraNgrokServiceInterface;
use App\Contracts\SupraProxyCommandServiceInterface;
use App\Contracts\SupraProxyServiceInterface;
use App\Contracts\SupraServiceInterface;
use App\Contracts\SupraSiteServiceInterface;
use App\Services\CloudflaredService;
use App\Services\FileService;
use App\Services\GitService;
use App\Services\MediaService;
use App\Services\MysqlService;
use App\Services\NodeService;
use App\Services\PhpVersionService;
use App\Services\SupraEditorService;
use App\Services\SupraInstallationService;
use App\Services\SupraNgrokService;
use App\Services\SupraProxyCommandService;
use App\Services\SupraProxyService;
use App\Services\SupraService;
use App\Services\SupraSiteService;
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
        $this->app->singleton(SupraEditorServiceInterface::class, SupraEditorService::class);
        $this->app->singleton(SupraInstallationServiceInterface::class, SupraInstallationService::class);
        $this->app->singleton(SupraServiceInterface::class, SupraService::class);
        $this->app->singleton(SupraSiteServiceInterface::class, SupraSiteService::class);
        $this->app->singleton(SupraProxyServiceInterface::class, SupraProxyService::class);
        $this->app->singleton(SupraNgrokServiceInterface::class, SupraNgrokService::class);
        $this->app->singleton(SupraProxyCommandServiceInterface::class, SupraProxyCommandService::class);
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
