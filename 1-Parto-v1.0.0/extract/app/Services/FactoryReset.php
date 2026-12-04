<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Cache;
use App\Core\Database;
use App\Core\Logger;

final class FactoryReset
{
    private const KEEP = ['schema_migrations', 'counties', 'county_shapes', 'subregions'];

    public static function tables(): array
    {
        $names = [];
        foreach (glob(BASE_PATH . '/app/migrations/*.sql') ?: [] as $file) {
            if (preg_match_all('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?(\w+)`?/i', (string) file_get_contents($file), $m)) {
                foreach ($m[1] as $name) {
                    $names[$name] = true;
                }
            }
        }
        $existing = Database::query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);
        return array_values(array_filter(array_keys($names), fn ($t) => in_array($t, $existing, true) && !in_array($t, self::KEEP, true)));
    }

    public static function run(int $adminId, bool $keepSettings): array
    {
        $tables = array_values(array_filter(self::tables(), fn ($t) => !($keepSettings && $t === 'settings')));
        $rows = 0;
        Database::transaction(function () use ($tables, $adminId, &$rows) {
            foreach ($tables as $t) {
                $rows += $t === 'users'
                    ? Database::query('DELETE FROM `users` WHERE `id` <> ?', [$adminId])->rowCount()
                    : Database::query('DELETE FROM `' . $t . '`')->rowCount();
            }
        });
        foreach ($tables as $t) {
            if ($t === 'users' || $t === 'settings') {
                continue;
            }
            try {
                Database::query('ALTER TABLE `' . $t . '` AUTO_INCREMENT = 1');
            } catch (\Throwable) {
            }
        }
        Cache::clear();
        foreach (array_merge(glob(BASE_PATH . '/storage/cache/imports/*.csv') ?: [], glob(BASE_PATH . '/storage/cache/imports/*.json') ?: []) as $file) {
            @unlink($file);
        }
        Logger::warning('Factory reset by user #' . $adminId . ': ' . count($tables) . ' tables, ' . $rows . ' rows' . ($keepSettings ? ', settings kept' : ''));
        return ['tables' => count($tables), 'rows' => $rows];
    }
}
