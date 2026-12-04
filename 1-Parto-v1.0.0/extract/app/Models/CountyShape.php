<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Cache;
use App\Core\Database;
use App\Core\Model;

final class CountyShape extends Model
{
    protected static string $table = 'county_shapes';
    protected static string $primaryKey = 'slug';

    public static function geometries(): array
    {
        return Cache::tags('county-shapes')->remember('all', 86400, function (): array {
            $out = [];
            foreach (Database::query('SELECT slug, geojson, source FROM county_shapes')->fetchAll() as $row) {
                $geometry = json_decode((string) $row['geojson'], true);
                if (is_array($geometry)) {
                    $out[$row['slug']] = ['geometry' => $geometry, 'source' => $row['source']];
                }
            }
            return $out;
        });
    }

    public static function store(string $slug, array $geometry, string $source): void
    {
        Database::query(
            'INSERT INTO county_shapes (slug, geojson, source, updated_at) VALUES (?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE geojson = VALUES(geojson), source = VALUES(source), updated_at = VALUES(updated_at)',
            [$slug, json_encode($geometry, JSON_UNESCAPED_SLASHES), $source]
        );
        Cache::tags('county-shapes')->flush();
    }
}
