<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Logger;
use App\Core\Model;

final class PageView extends Model
{
    protected static string $table = 'page_views';

    public static function record(string $path, string $sessionHash): void
    {
        try {
            self::insert(['path' => mb_substr($path, 0, 190), 'session_hash' => $sessionHash]);
        } catch (\Throwable $e) {
            Logger::warning('page view not recorded: ' . $e->getMessage());
        }
    }

    public static function uniqueSince(string $interval = '1 DAY'): int
    {
        $interval = in_array($interval, ['1 DAY', '7 DAY', '30 DAY'], true) ? $interval : '1 DAY';
        return (int) Database::query(
            "SELECT COUNT(DISTINCT session_hash) FROM page_views WHERE created_at >= NOW() - INTERVAL {$interval}"
        )->fetchColumn();
    }

    public static function dailyUniques(int $days = 7): array
    {
        $rows = Database::query(
            'SELECT DATE(created_at) d, COUNT(DISTINCT session_hash) n FROM page_views
             WHERE created_at >= CURDATE() - INTERVAL ? DAY GROUP BY DATE(created_at)',
            [$days - 1]
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        return self::fillDays($rows, $days);
    }

    public static function fillDays(array $rows, int $days): array
    {
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $out[] = (int) ($rows[date('Y-m-d', strtotime("-{$i} day"))] ?? 0);
        }
        return $out;
    }

    public static function uniqueBetween(\App\Services\DateRange $range): int
    {
        return (int) Database::query(
            'SELECT COUNT(DISTINCT session_hash) FROM page_views WHERE created_at BETWEEN ? AND ?',
            [$range->start(), $range->end()]
        )->fetchColumn();
    }

    public static function viewsBetween(\App\Services\DateRange $range): int
    {
        return (int) Database::query(
            'SELECT COUNT(*) FROM page_views WHERE created_at BETWEEN ? AND ?',
            [$range->start(), $range->end()]
        )->fetchColumn();
    }

    public static function dailyUniquesBetween(\App\Services\DateRange $range): array
    {
        $rows = Database::query(
            'SELECT DATE(created_at) d, COUNT(DISTINCT session_hash) n FROM page_views
             WHERE created_at BETWEEN ? AND ? GROUP BY DATE(created_at)',
            [$range->start(), $range->end()]
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        return array_map(fn (string $day) => (int) ($rows[$day] ?? 0), array_combine($range->days(), $range->days()));
    }

    public static function topPathsBetween(\App\Services\DateRange $range, int $limit = 6): array
    {
        return Database::query(
            'SELECT path, COUNT(*) n FROM page_views WHERE created_at BETWEEN ? AND ? GROUP BY path ORDER BY n DESC LIMIT ' . max(1, $limit),
            [$range->start(), $range->end()]
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
    }
}
