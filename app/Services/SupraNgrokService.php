<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\SupraNgrokServiceInterface;
use App\Services\Native\NgrokService;

final class SupraNgrokService implements SupraNgrokServiceInterface
{
    public function __construct(
        private readonly NgrokService $ngrok,
    ) {}

    public function shareSite(string $site): array
    {
        $result = $this->ngrok->share($site);

        return [
            'url' => $result['url'],
            'pid' => $result['pid'],
        ];
    }

    public function fetchShareUrl(): ?string
    {
        return $this->ngrok->fetchUrl();
    }

    public function stopSharing(): void
    {
        $this->ngrok->stop();
    }

    public function isSharing(): bool
    {
        return $this->ngrok->isSharing();
    }

    public function isNgrokInstalled(): bool
    {
        return $this->ngrok->isInstalled();
    }
}
