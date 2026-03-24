<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\AutoStartAction;
use App\Actions\BuildTrayMenuAction;
use App\Jobs\WatchdogJob;
use App\Models\AppSetting;
use Illuminate\Support\Facades\Schedule;
use Native\Laravel\Contracts\ProvidesPhpIni;
use Native\Laravel\Facades\Window;

final class NativeAppServiceProvider implements ProvidesPhpIni
{
    /**
     * Executed once the native application has been booted.
     * Use this method to open windows, register global shortcuts, etc.
     */
    public function boot(): void
    {
        $setupComplete = AppSetting::getValue('setup_complete') === 'true';

        Window::open()
            ->route($setupComplete ? 'dashboard' : 'setup.index');

        app(AutoStartAction::class)->execute();

        Schedule::job(WatchdogJob::class)->everyTenSeconds();

        app(BuildTrayMenuAction::class)->execute();
    }

    /**
     * Return an array of php.ini directives to be set.
     *
     * @return array<string, mixed>
     */
    public function phpIni(): array
    {
        return [];
    }
}
