<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class SurveyResponse extends Model
{
    protected static string $table = 'survey_responses';

    public static function record(string $visitorHash, array $answers): bool
    {
        $statement = Database::query(
            'INSERT IGNORE INTO survey_responses (visitor_hash, county_slug, outage, shift, feature, recommend, idea) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$visitorHash, $answers['county'], $answers['outage'], $answers['shift'], $answers['feature'], $answers['recommend'], $answers['idea'] ?: null]
        );
        return $statement->rowCount() > 0;
    }

    public static function answeredBy(string $visitorHash): bool
    {
        return (bool) Database::query('SELECT 1 FROM survey_responses WHERE visitor_hash = ? LIMIT 1', [$visitorHash])->fetchColumn();
    }

    public static function total(?string $from = null, ?string $to = null): int
    {
        [$where, $params] = self::range($from, $to);
        return (int) Database::query('SELECT COUNT(*) FROM survey_responses' . $where, $params)->fetchColumn();
    }

    public static function distribution(string $column, ?string $from = null, ?string $to = null): array
    {
        if (!in_array($column, ['outage', 'shift', 'feature', 'recommend', 'county_slug'], true)) {
            return [];
        }
        [$where, $params] = self::range($from, $to);
        return Database::query(
            "SELECT `{$column}`, COUNT(*) FROM survey_responses{$where} GROUP BY `{$column}`",
            $params
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    public static function averageRecommend(?string $from = null, ?string $to = null): float
    {
        [$where, $params] = self::range($from, $to);
        return (float) Database::query('SELECT COALESCE(AVG(recommend), 0) FROM survey_responses' . $where, $params)->fetchColumn();
    }

    public static function ideas(int $limit = 12, ?string $from = null, ?string $to = null): array
    {
        [$where, $params] = self::range($from, $to);
        $where .= ($where === '' ? ' WHERE' : ' AND') . " idea IS NOT NULL AND idea <> ''";
        return Database::query(
            'SELECT idea, county_slug, created_at FROM survey_responses' . $where . ' ORDER BY id DESC LIMIT ' . max(1, $limit),
            $params
        )->fetchAll();
    }

    public static function export(?string $from = null, ?string $to = null): array
    {
        [$where, $params] = self::range($from, $to);
        return Database::query(
            'SELECT created_at, county_slug, outage, shift, feature, recommend, idea FROM survey_responses' . $where . ' ORDER BY id',
            $params
        )->fetchAll();
    }

    private static function range(?string $from, ?string $to): array
    {
        $parts = [];
        $params = [];
        if ($from !== null) {
            $parts[] = 'created_at >= ?';
            $params[] = $from . ' 00:00:00';
        }
        if ($to !== null) {
            $parts[] = 'created_at <= ?';
            $params[] = $to . ' 23:59:59';
        }
        return [$parts ? ' WHERE ' . implode(' AND ', $parts) : '', $params];
    }
}
