<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class NationalPeak extends Model
{
    protected static string $table = 'national_peaks';
    protected static string $primaryKey = 'day';
    protected static array $fillable = ['day', 'peak_mw', 'peak_time', 'day_peak_mw', 'day_peak_time', 'source'];

    public static function recent(int $days = 30): array
    {
        return Database::query(
            'SELECT * FROM national_peaks ORDER BY day DESC LIMIT ' . max(1, min(400, $days))
        )->fetchAll();
    }

    public static function save(array $row): void
    {
        Database::query(
            'INSERT INTO national_peaks (day, peak_mw, peak_time, day_peak_mw, day_peak_time, source) VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE peak_mw = VALUES(peak_mw), peak_time = VALUES(peak_time),
             day_peak_mw = VALUES(day_peak_mw), day_peak_time = VALUES(day_peak_time), source = VALUES(source)',
            [$row['day'], $row['peak_mw'], $row['peak_time'] ?: null, $row['day_peak_mw'] ?: null, $row['day_peak_time'] ?: null, $row['source'] ?? 'igmc.ir']
        );
    }

    public static function upsert(array $row, int $datasetId): int
    {
        return Database::query(
            'INSERT INTO national_peaks (day, peak_mw, peak_time, day_peak_mw, day_peak_time, source, dataset_id) VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE dataset_id = IF(peak_mw <=> VALUES(peak_mw) AND peak_time <=> VALUES(peak_time) AND day_peak_mw <=> VALUES(day_peak_mw) AND day_peak_time <=> VALUES(day_peak_time) AND source <=> VALUES(source), dataset_id, VALUES(dataset_id)),
             peak_mw = VALUES(peak_mw), peak_time = VALUES(peak_time), day_peak_mw = VALUES(day_peak_mw), day_peak_time = VALUES(day_peak_time), source = VALUES(source)',
            [$row['day'], $row['peak_mw'], $row['peak_time'], $row['day_peak_mw'], $row['day_peak_time'], $row['source'], $datasetId]
        )->rowCount();
    }


    public static function summary(): array
    {
        $row = Database::query('SELECT COUNT(*) AS n, MIN(day) AS first, MAX(day) AS last, MAX(peak_mw) AS top FROM national_peaks')->fetch();
        return $row ?: ['n' => 0, 'first' => null, 'last' => null, 'top' => null];
    }

    public static function lastDays(int $days = 90): array
    {
        return array_reverse(self::recent($days));
    }
}
