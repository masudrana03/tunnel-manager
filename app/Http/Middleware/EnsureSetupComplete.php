<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\AppSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureSetupComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        if (AppSetting::getValue('setup_complete') !== 'true') {
            return redirect()->route('setup.index');
        }

        return $next($request);
    }
}
