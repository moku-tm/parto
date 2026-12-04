<?php
declare(strict_types=1);

namespace App\Core;

final class Config
{
    private static array $items = [];
    private static bool $hasLocal = false;

    public static function load(string $basePath): void
    {
        self::$items = require $basePath . '/config/config.php';
        self::$hasLocal = is_file($basePath . '/config/config.local.php');
    }

    public static function writeLocal(string $basePath, array $values): bool
    {
        $file = $basePath . '/config/config.local.php';
        $php = "<?php\n// Written by the Parto installer on " . date('Y-m-d H:i') . ". Never shipped in update zips.\n"
            . 'return ' . var_export($values, true) . ";\n";
        $tmp = $file . '.tmp';
        if (@file_put_contents($tmp, $php, LOCK_EX) === false || !@rename($tmp, $file)) {
            @unlink($tmp);
            return false;
        }
        @chmod($file, 0640);
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($file, true);
        }
        self::load($basePath);
        return true;
    }

    public static function hasLocal(): bool
    {
        return self::$hasLocal;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::$items;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }

    public static function set(string $key, mixed $value): void
    {
        $ref = &self::$items;
        foreach (explode('.', $key) as $segment) {
            if (!isset($ref[$segment]) || !is_array($ref[$segment])) {
                $ref[$segment] = [];
            }
            $ref = &$ref[$segment];
        }
        $ref = $value;
    }
}
