<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class WeatherHourly extends Model
{
    protected static string $table = 'weather_hourly';
    protected static string $primaryKey = 'province_id';

    public static function upsert(array $row, int $datasetId): int
    {
        return Database::query(
            'INSERT INTO weather_hourly (province_id, city, ts, temp_c, humidity, wind_kmh, dataset_id) VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE dataset_id = IF(temp_c <=> VALUES(temp_c) AND humidity <=> VALUES(humidity) AND wind_kmh <=> VALUES(wind_kmh), dataset_id, VALUES(dataset_id)),
             temp_c = VALUES(temp_c), humidity = VALUES(humidity), wind_kmh = VALUES(wind_kmh)',
            [$row['province_id'], (string) ($row['city'] ?? ''), $row['ts'], $row['temp_c'], $row['humidity'], $row['wind_kmh'], $datasetId]
        )->rowCount();
    }

    public static function summary(): array
    {
        $row = Database::query('SELECT COUNT(*) AS n, MIN(ts) AS first, MAX(ts) AS last, COUNT(DISTINCT province_id) AS provinces FROM weather_hourly')->fetch();
        return $row ?: ['n' => 0, 'first' => null, 'last' => null, 'provinces' => 0];
    }

    public static function provinceIds(): array
    {
        return array_map('intval', Database::query('SELECT DISTINCT province_id FROM weather_hourly')->fetchAll(\PDO::FETCH_COLUMN));
    }

    public static function cities(int $provinceId): array
    {
        return Database::query('SELECT DISTINCT city FROM weather_hourly WHERE province_id = ? ORDER BY city', [$provinceId])->fetchAll(\PDO::FETCH_COLUMN);
    }

    public static function lastDays(int $provinceId, int $days = 7, ?string $city = null): array
    {
        $where = 'province_id = ?' . ($city !== null ? ' AND city = ?' : '');
        $params = $city !== null ? [$provinceId, $city] : [$provinceId];
        $last = Database::query('SELECT MAX(ts) FROM weather_hourly WHERE ' . $where, $params)->fetchColumn();
        if (!$last) {
            return [];
        }
        $from = date('Y-m-d H:i:s', (int) strtotime((string) $last) - max(1, $days) * 86400);
        return Database::query(
            'SELECT province_id, city, ts, temp_c, humidity, wind_kmh, dataset_id FROM weather_hourly WHERE ' . $where . ' AND ts > ? ORDER BY ts, city',
            array_merge($params, [$from])
        )->fetchAll();
    }

    public static function dailyMean(array $cities): array
    {
        if ($cities === []) {
            return ['days' => [], 'cities' => []];
        }
        $marks = implode(', ', array_fill(0, count($cities), '?'));
        $used = Database::query('SELECT DISTINCT city FROM weather_hourly WHERE city IN (' . $marks . ')', array_values($cities))->fetchAll(\PDO::FETCH_COLUMN);
        if ($used === []) {
            return ['days' => [], 'cities' => []];
        }
        $marks = implode(', ', array_fill(0, count($used), '?'));
        $rows = Database::query(
            'SELECT DATE(ts) AS day, AVG(temp_c) AS temp FROM weather_hourly WHERE city IN (' . $marks . ') GROUP BY DATE(ts) ORDER BY day',
            $used
        )->fetchAll();
        $days = [];
        foreach ($rows as $r) {
            $days[(string) $r['day']] = round((float) $r['temp'], 2);
        }
        return ['days' => $days, 'cities' => $used];
    }
}
