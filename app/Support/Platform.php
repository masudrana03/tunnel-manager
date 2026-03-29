<?php

declare(strict_types=1);

namespace App\Support;

final class Platform
{
    public static function isMacos(): bool
    {
        return PHP_OS_FAMILY === 'Darwin';
    }

    public static function isLinux(): bool
    {
        return PHP_OS_FAMILY === 'Linux';
    }

    public static function isAppleSilicon(): bool
    {
        return self::isMacos() && php_uname('m') === 'arm64';
    }

    /**
     * Homebrew prefix: /opt/homebrew (Apple Silicon) or /usr/local (Intel).
     */
    public static function brewPrefix(): string
    {
        return self::isAppleSilicon() ? '/opt/homebrew' : '/usr/local';
    }

    /**
     * Homebrew log directory.
     */
    public static function brewLogPath(): string
    {
        return self::brewPrefix().'/var/log';
    }

    /**
     * Build a service management command for the current platform.
     *
     * @return array<int, string>
     */
    public static function serviceCommand(string $action, string $service): array
    {
        if (self::isMacos()) {
            return ['brew', 'services', $action, $service];
        }

        return ['systemctl', $action, $service];
    }
}
