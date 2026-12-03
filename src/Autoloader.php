<?php

declare(strict_types=1);

namespace RiffRaff;

/**
 * PSR-4 autoloader used when Composer's vendor/autoload.php is not present
 * (e.g. when the plugin is installed by downloading the release zip rather
 * than via Composer).
 */
final class Autoloader
{
    private const PREFIX = 'RiffRaff\\';

    public static function register(): void
    {
        spl_autoload_register([self::class, 'load']);
    }

    public static function load(string $class): void
    {
        if (strncmp($class, self::PREFIX, strlen(self::PREFIX)) !== 0) {
            return;
        }

        $relative = substr($class, strlen(self::PREFIX));
        $path = __DIR__ . DIRECTORY_SEPARATOR . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';

        if (is_readable($path)) {
            require_once $path;
        }
    }
}
