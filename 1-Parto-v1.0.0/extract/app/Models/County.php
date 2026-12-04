<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Cache;
use App\Core\Model;

final class County extends Model
{
    protected static string $table = 'counties';

    public static function allCached(): array
    {
        $rows = Cache::remember('counties:all', 600, fn () => self::national(self::all('name_fa')));
        if (!self::isNational($rows) && \App\Services\Sources\NeshanRegion::ensure()) {
            Cache::forget('counties:all');
            $rows = Cache::remember('counties:all', 600, fn () => self::national(self::all('name_fa')));
        }
        return $rows;
    }

    private static function national(array $rows): array
    {
        $rows = array_values(array_filter($rows, fn ($row) => empty($row['part_id']) && empty($row['parent_id'])));
        $synced = array_values(array_filter($rows, fn ($row) => !empty($row['neshan_id'])));
        return $synced !== [] ? $synced : $rows;
    }

    private static function isNational(array $rows): bool
    {
        return $rows !== [] && !empty($rows[0]['neshan_id']);
    }

    public static function findBySlug(string $slug): ?array
    {
        foreach (self::allCached() as $county) {
            if ($county['slug'] === $slug) {
                return $county;
            }
        }
        return null;
    }
}
