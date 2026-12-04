<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Cache;
use App\Core\Database;
use App\Core\Model;

final class Subregion extends Model
{
    protected static string $table = 'subregions';

    public static function forProvince(int $provinceId): array
    {
        return Cache::remember(self::cacheKey($provinceId), 600, fn () => Database::query(
            'SELECT id, province_id, neshan_id, slug, name_fa, lat, lng, population, synced_at FROM subregions WHERE province_id = ? ORDER BY name_fa',
            [$provinceId]
        )->fetchAll());
    }

    public static function forget(int $provinceId): void
    {
        Cache::forget(self::cacheKey($provinceId));
    }

    private static function cacheKey(int $provinceId): string
    {
        return 'subregions:list:' . $provinceId;
    }
}
