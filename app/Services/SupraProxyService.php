<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\SupraProxyServiceInterface;
use App\Services\Native\ProxyService;
use BadMethodCallException;

class SupraProxyService implements SupraProxyServiceInterface
{
    public function __construct(
        private readonly ProxyService $proxy,
    ) {}

    public function listProxies(): array
    {
        return $this->proxy->listProxies();
    }

    public function proxy(string $name, string $url): void
    {
        $this->proxy->proxy($name, $url);
    }

    public function unproxy(string $name): void
    {
        $this->proxy->unproxy($name);
    }

    public function isProxySecured(string $name): bool
    {
        foreach ($this->proxy->listProxies() as $proxy) {
            if ($proxy['name'] === $name) {
                return $proxy['secured'];
            }
        }

        return false;
    }

    public function secureProxy(string $name): void
    {
        throw new BadMethodCallException('Certificate management not implemented');
    }

    public function unsecureProxy(string $name): void
    {
        throw new BadMethodCallException('Certificate management not implemented');
    }
}
