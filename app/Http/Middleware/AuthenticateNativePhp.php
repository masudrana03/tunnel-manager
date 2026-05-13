<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticateNativePhp
{
    /**
     * Auto-authenticate a default user when running inside NativePHP's Electron shell.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() !== null) {
            return $next($request);
        }

        if (! $this->isNativePhpRequest($request)) {
            return $next($request);
        }

        $user = User::query()->first();

        if ($user === null) {
            $user = User::query()->create([
                'name' => 'Admin',
                'email' => 'admin@tunnelmanager.local',
                'password' => Hash::make(Str::random(32)),
            ]);
        }

        auth()->login($user);

        return $next($request);
    }

    private function isNativePhpRequest(Request $request): bool
    {
        $userAgent = $request->header('User-Agent', '');

        if (str_contains($userAgent, 'Electron')) {
            return true;
        }

        $secret = $request->header('X-Nativephp-Secret');

        return $request->ip() === '127.0.0.1'
            && $secret !== null
            && $secret !== '';
    }
}
