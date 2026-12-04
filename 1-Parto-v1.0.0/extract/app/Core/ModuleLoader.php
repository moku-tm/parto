<?php
declare(strict_types=1);

namespace App\Core;

final class ModuleLoader
{
    private static array $modules = [];

    public static function load(string $modulesDir, Router $router): void
    {
        foreach (glob(rtrim($modulesDir, '/') . '/*/module.php') ?: [] as $file) {
            $folder = basename(dirname($file));
            if ($folder[0] === '_' || $folder[0] === '.') {
                continue;
            }
            try {
                $def = (static fn (string $__f) => require $__f)($file);
                self::validate($def, $folder);
                ($def['routes'])($router);
                self::$modules[$def['name']] = $def;
            } catch (\Throwable $e) {
                Logger::error("Module '{$folder}' skipped: " . $e->getMessage());
            }
        }
    }

    public static function all(): array
    {
        return self::$modules;
    }

    public static function menu(): array
    {
        $items = [];
        foreach (self::$modules as $name => $def) {
            foreach ($def['menu'] as $item) {
                if (!isset($item['title'], $item['url'])) {
                    continue;
                }
                $items[] = [
                    'title'  => (string) $item['title'],
                    'url'    => (string) $item['url'],
                    'icon'   => (string) ($item['icon'] ?? 'ti-puzzle'),
                    'module' => $name,
                ];
            }
        }
        return $items;
    }

    private static function validate(mixed $def, string $folder): void
    {
        if (!is_array($def)) {
            throw new \UnexpectedValueException('module.php must return an array');
        }
        if (($def['name'] ?? null) !== $folder || !preg_match('/^[a-z][a-z0-9_]*$/', $folder)) {
            throw new \UnexpectedValueException("'name' must equal the folder name (a-z, 0-9, _)");
        }
        if (!is_callable($def['routes'] ?? null)) {
            throw new \UnexpectedValueException("'routes' must be callable");
        }
        if (!is_array($def['menu'] ?? null)) {
            throw new \UnexpectedValueException("'menu' must be an array");
        }
        if (($def['table_prefix'] ?? null) !== $folder . '_') {
            throw new \UnexpectedValueException("'table_prefix' must be '{$folder}_'");
        }
    }
}
