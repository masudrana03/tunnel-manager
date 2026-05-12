<?php

declare(strict_types=1);

namespace App\Contracts;

interface SupraSiteServiceInterface
{
    /**
     * @return array<int, array{name: string, path: string, secured: bool, phpVersion: ?string}>
     */
    public function listLinkedSites(): array;

    /**
     * @return array<int, array{path: string}>
     */
    public function listParkedPaths(): array;

    /**
     * @return array<int, array{name: string, path: string, secured: bool}>
     */
    public function listSitesByPath(string $path): array;

    public function link(string $path, string $name): void;

    public function unlink(string $name): void;

    public function park(string $path): void;

    public function forget(string $path): void;

    public function getTld(): string;

    public function isSecured(string $site): bool;

    public function copyUrl(string $url): void;

    public function openFolder(string $path): void;

    public function openInBrowser(string $url): void;

    public function secure(string $site): void;

    public function unsecure(string $site): void;

    public function getIsolatedVersion(string $site): ?string;

    public function isolate(string $site, string $phpVersion): void;

    public function unisolate(string $site): void;
}
