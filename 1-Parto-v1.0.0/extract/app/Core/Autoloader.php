<?php
declare(strict_types=1);

namespace App\Core;

final class Autoloader
{
    private static array $prefixes = [];

    public static function register(string $basePath): void
    {
        self::$prefixes = [
            'App\\'     => $basePath . '/app/',
            'Modules\\' => $basePath . '/modules/',
        ];
        spl_autoload_register([self::class, 'load']);
    }

    private static function load(string $class): void
    {
        foreach (self::$prefixes as $prefix => $dir) {
            if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
                continue;
            }
            $relative = substr($class, strlen($prefix));
            $file = $dir . str_replace('\\', '/', $relative) . '.php';
            if (is_file($file)) {
                require $file;
            }
            return;
        }
    }
}
