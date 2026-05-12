<?php

declare(strict_types=1);

namespace App\Contracts;

interface SupraNgrokServiceInterface
{
    /** @return array{url: string, pid: int} */
    public function shareSite(string $site): array;

    public function fetchShareUrl(): ?string;

    public function stopSharing(): void;

    public function isSharing(): bool;

    public function isNgrokInstalled(): bool;
}
