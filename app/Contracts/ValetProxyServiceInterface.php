<?php

declare(strict_types=1);

namespace App\Contracts;

interface ValetProxyServiceInterface
{
    /**
     * @return array<int, array{name: string, url: string, secured: bool}>
     */
    public function listProxies(): array;

    public function proxy(string $name, string $url): void;

    public function unproxy(string $name): void;

    public function isProxySecured(string $name): bool;

    public function secureProxy(string $name): void;

    public function unsecureProxy(string $name): void;
}
