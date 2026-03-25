<?php

declare(strict_types=1);

namespace App\Contracts;

interface ValetSiteServiceInterface
{
    /**
     * @return array<int, array{name: string, path: string, secured: bool}>
     */
    public function listLinkedSites(): array;

    /**
     * @return array<int, array{path: string}>
     */
    public function listParkedPaths(): array;

    public function link(string $path, string $name): void;

    public function unlink(string $name): void;

    public function park(string $path): void;

    public function forget(string $path): void;

    public function isSecured(string $site): bool;
}
