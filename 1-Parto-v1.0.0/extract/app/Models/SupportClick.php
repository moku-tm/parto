<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class SupportClick extends Model
{
    protected static string $table = 'support_taps';

    public static function record(string $countySlug, string $visitorHash): bool
    {
        $st = Database::query(
            'INSERT IGNORE INTO support_taps (county_slug, visitor_hash, day) VALUES (?, ?, CURDATE())',
            [$countySlug, $visitorHash]
        );
        return $st->rowCount() > 0;
    }

    public static function recordAlert(int $alertId, ?int $countyId, string $hash): bool
    {
        $st = Database::query(
            'INSERT IGNORE INTO support_clicks (alert_id, county_id, session_hash) VALUES (?, ?, ?)',
            [$alertId, $countyId, $hash]
        );
        return $st->rowCount() > 0;
    }

    public static function alertsClickedBy(string $hash, array $alertIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $alertIds)));
        if ($ids === []) {
            return [];
        }
        $marks = implode(', ', array_fill(0, count($ids), '?'));
        return array_map('intval', Database::query(
            "SELECT alert_id FROM support_clicks WHERE session_hash = ? AND alert_id IN ({$marks})",
            [$hash, ...$ids]
        )->fetchAll(\PDO::FETCH_COLUMN));
    }

    public static function forAlert(int $alertId): int
    {
        return (int) Database::query('SELECT COUNT(*) FROM support_clicks WHERE alert_id = ?', [$alertId])->fetchColumn();
    }

    public static function alertClicksToday(): int
    {
        return (int) Database::query('SELECT COUNT(*) FROM support_clicks WHERE created_at >= CURDATE()')->fetchColumn();
    }

    public static function hasToday(string $countySlug, string $visitorHash): bool
    {
        return (bool) Database::query(
            'SELECT 1 FROM support_taps WHERE county_slug = ? AND visitor_hash = ? AND day = CURDATE() LIMIT 1',
            [$countySlug, $visitorHash]
        )->fetchColumn();
    }

    public static function todayFor(string $countySlug): int
    {
        return (int) Database::query(
            'SELECT COUNT(*) FROM support_taps WHERE county_slug = ? AND day = CURDATE()',
            [$countySlug]
        )->fetchColumn();
    }

    public static function todayByCounty(): array
    {
        return Database::query(
            'SELECT county_slug, COUNT(*) FROM support_taps WHERE day = CURDATE() GROUP BY county_slug'
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    public static function todayForVisitor(string $visitorHash): array
    {
        return Database::query(
            'SELECT county_slug FROM support_taps WHERE visitor_hash = ? AND day = CURDATE()',
            [$visitorHash]
        )->fetchAll(\PDO::FETCH_COLUMN);
    }

    public static function totalAll(): int
    {
        return (int) Database::query('SELECT COUNT(*) FROM support_taps')->fetchColumn();
    }

    public static function totalToday(): int
    {
        return (int) Database::query('SELECT COUNT(*) FROM support_taps WHERE day = CURDATE()')->fetchColumn();
    }

    public static function countSince(string $interval = '1 DAY'): int
    {
        $interval = in_array($interval, ['1 DAY', '7 DAY', '30 DAY'], true) ? $interval : '1 DAY';
        return (int) Database::query(
            "SELECT COUNT(*) FROM support_taps WHERE created_at >= NOW() - INTERVAL {$interval}"
        )->fetchColumn();
    }

    public static function hourly(int $hours = 24): array
    {
        $rows = Database::query(
            "SELECT DATE_FORMAT(created_at, '%Y-%m-%d %H') h, COUNT(*) n FROM support_taps
             WHERE created_at >= NOW() - INTERVAL ? HOUR GROUP BY h",
            [$hours]
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        $out = [];
        for ($i = $hours - 1; $i >= 0; $i--) {
            $out[] = (int) ($rows[date('Y-m-d H', time() - $i * 3600)] ?? 0);
        }
        return $out;
    }

    public static function daily(int $days = 7): array
    {
        $rows = Database::query(
            'SELECT day d, COUNT(*) n FROM support_taps WHERE day >= CURDATE() - INTERVAL ? DAY GROUP BY day',
            [$days - 1]
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        return PageView::fillDays($rows, $days);
    }

    public static function countBetween(\App\Services\DateRange $range): int
    {
        return (int) Database::query(
            'SELECT COUNT(*) FROM support_taps WHERE day BETWEEN ? AND ?',
            [$range->from, $range->to]
        )->fetchColumn();
    }

    public static function dailyBetween(\App\Services\DateRange $range): array
    {
        $rows = Database::query(
            'SELECT day, COUNT(*) FROM support_taps WHERE day BETWEEN ? AND ? GROUP BY day',
            [$range->from, $range->to]
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        return array_map(fn (string $day) => (int) ($rows[$day] ?? 0), array_combine($range->days(), $range->days()));
    }

    public static function byCountyBetween(\App\Services\DateRange $range): array
    {
        return Database::query(
            'SELECT county_slug, COUNT(*) FROM support_taps WHERE day BETWEEN ? AND ? GROUP BY county_slug',
            [$range->from, $range->to]
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
    }
}
