<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Cache;
use App\Core\Database;
use App\Core\Model;

final class Setting extends Model
{
    protected static string $table = 'settings';
    protected static string $primaryKey = 'key';

    public static function value(string $key, ?string $default = null): ?string
    {
        $all = Cache::tags('settings')->remember('all', 300, fn () => Database::query('SELECT `key`, `value` FROM settings')->fetchAll(\PDO::FETCH_KEY_PAIR));
        $value = $all[$key] ?? null;
        return $value === null || $value === '' ? $default : (string) $value;
    }

    public static function put(string $key, ?string $value): void
    {
        Database::query(
            'INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
            [$key, $value]
        );
        Cache::tags('settings')->flush();
    }
}
