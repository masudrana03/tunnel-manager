<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Log;

final class SupraLoggerService
{
    private const string CHANNEL = 'supra';

    public function serviceStarted(string $service): void
    {
        Log::channel(self::CHANNEL)->info('[SERVICE] Started', ['service' => $service]);
    }

    public function serviceStopped(string $service): void
    {
        Log::channel(self::CHANNEL)->info('[SERVICE] Stopped', ['service' => $service]);
    }

    public function serviceFailed(string $service, string $error): void
    {
        Log::channel(self::CHANNEL)->error('[SERVICE] Failed', ['service' => $service, 'error' => $error]);
    }

    public function siteLinked(string $site, string $path): void
    {
        Log::channel(self::CHANNEL)->info('[SITE] Linked', ['site' => $site, 'path' => $path]);
    }

    public function siteUnlinked(string $site): void
    {
        Log::channel(self::CHANNEL)->info('[SITE] Unlinked', ['site' => $site]);
    }

    public function siteSecured(string $site): void
    {
        Log::channel(self::CHANNEL)->info('[SITE] SSL enabled', ['site' => $site]);
    }

    public function siteUnsecured(string $site): void
    {
        Log::channel(self::CHANNEL)->info('[SITE] SSL removed', ['site' => $site]);
    }

    public function dnsConfigured(string $domain): void
    {
        Log::channel(self::CHANNEL)->info('[DNS] Configured', ['domain' => $domain]);
    }

    public function dnsFallbackActive(): void
    {
        Log::channel(self::CHANNEL)->info('[DNS] Fallback DNS active (8.8.8.8)');
    }

    public function nginxConfigCreated(string $site): void
    {
        Log::channel(self::CHANNEL)->info('[NGINX] Config created', ['site' => $site]);
    }

    public function nginxConfigRemoved(string $site): void
    {
        Log::channel(self::CHANNEL)->info('[NGINX] Config removed', ['site' => $site]);
    }

    public function nginxTestFailed(string $output): void
    {
        Log::channel(self::CHANNEL)->error('[NGINX] Config test failed', ['output' => $output]);
    }

    public function proxyCreated(string $name, string $url): void
    {
        Log::channel(self::CHANNEL)->info('[PROXY] Created', ['name' => $name, 'url' => $url]);
    }

    public function proxyRemoved(string $name): void
    {
        Log::channel(self::CHANNEL)->info('[PROXY] Removed', ['name' => $name]);
    }

    public function tunnelStarted(string $name, int $pid): void
    {
        Log::channel(self::CHANNEL)->info('[TUNNEL] Started', ['name' => $name, 'pid' => $pid]);
    }

    public function tunnelStopped(string $name): void
    {
        Log::channel(self::CHANNEL)->info('[TUNNEL] Stopped', ['name' => $name]);
    }

    public function tunnelError(string $name, string $error): void
    {
        Log::channel(self::CHANNEL)->error('[TUNNEL] Error', ['name' => $name, 'error' => $error]);
    }

    public function databaseCreated(string $name): void
    {
        Log::channel(self::CHANNEL)->info('[MYSQL] Database created', ['database' => $name]);
    }

    public function databaseDropped(string $name): void
    {
        Log::channel(self::CHANNEL)->info('[MYSQL] Database dropped', ['database' => $name]);
    }

    public function databaseError(string $operation, string $error): void
    {
        Log::channel(self::CHANNEL)->error('[MYSQL] Error', ['operation' => $operation, 'error' => $error]);
    }

    public function diagnosticRun(string $check, string $status, ?string $message = null): void
    {
        Log::channel(self::CHANNEL)->info('[DIAG] '.$check, ['status' => $status, 'message' => $message]);
    }

    public function error(string $context, string $message, array $data = []): void
    {
        Log::channel(self::CHANNEL)->error('[ERROR] '.$context, array_merge(['message' => $message], $data));
    }

    public function warning(string $context, string $message, array $data = []): void
    {
        Log::channel(self::CHANNEL)->warning('[WARN] '.$context, array_merge(['message' => $message], $data));
    }
}
