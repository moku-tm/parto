<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class ClimateNormal extends Model
{
    protected static string $table = 'climate_normals';
    protected static string $primaryKey = 'province_id';

    public static function upsert(array $row, int $datasetId): int
    {
        $hour = $row['hour'] ?? null;
        return Database::query(
            'INSERT INTO climate_normals (province_id, city, month, hour, hour_key, temp_mean, temp_min, temp_max, period, dataset_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE dataset_id = IF(temp_mean <=> VALUES(temp_mean) AND temp_min <=> VALUES(temp_min) AND temp_max <=> VALUES(temp_max) AND period <=> VALUES(period), dataset_id, VALUES(dataset_id)),
             temp_mean = VALUES(temp_mean), temp_min = VALUES(temp_min), temp_max = VALUES(temp_max), period = VALUES(period)',
            [$row['province_id'], (string) ($row['city'] ?? ''), $row['month'], $hour, $hour ?? 24, $row['temp_mean'], $row['temp_min'], $row['temp_max'], $row['period'], $datasetId]
        )->rowCount();
    }

    public static function summary(): array
    {
        $row = Database::query('SELECT COUNT(*) AS n, COUNT(DISTINCT province_id) AS provinces, SUM(hour IS NOT NULL) AS hourly, MAX(period) AS period FROM climate_normals')->fetch();
        return $row ?: ['n' => 0, 'provinces' => 0, 'hourly' => 0, 'period' => null];
    }

    public static function provinceIds(): array
    {
        return array_map('intval', Database::query('SELECT DISTINCT province_id FROM climate_normals')->fetchAll(\PDO::FETCH_COLUMN));
    }

    public static function cities(int $provinceId): array
    {
        return Database::query('SELECT DISTINCT city FROM climate_normals WHERE province_id = ? ORDER BY city', [$provinceId])->fetchAll(\PDO::FETCH_COLUMN);
    }

    public static function forProvince(int $provinceId, string $city = ''): array
    {
        return Database::query(
            'SELECT province_id, city, month, hour, temp_mean, temp_min, temp_max, period, dataset_id FROM climate_normals WHERE province_id = ? AND city = ? ORDER BY month, hour_key',
            [$provinceId, $city]
        )->fetchAll();
    }
}
