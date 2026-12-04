<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Alert extends Model
{
    protected static string $table = 'alerts';

    public static function active(?int $countyId = null): array
    {
        $sql = 'SELECT a.*, c.name_fa AS county_name FROM alerts a
                LEFT JOIN counties c ON c.id = a.county_id AND c.part_id IS NULL
                WHERE a.starts_at <= NOW() AND (a.ends_at IS NULL OR a.ends_at > NOW())';
        $params = [];
        if ($countyId !== null) {
            $sql .= ' AND (a.county_id IS NULL OR a.county_id = ?)';
            $params[] = $countyId;
        }
        return Database::query($sql . ' ORDER BY a.starts_at DESC LIMIT 50', $params)->fetchAll();
    }

    public static function upcoming(): array
    {
        return Database::query(
            'SELECT a.*, c.name_fa AS county_name FROM alerts a LEFT JOIN counties c ON c.id = a.county_id AND c.part_id IS NULL
             WHERE a.starts_at > NOW() AND (a.ends_at IS NULL OR a.ends_at > NOW()) ORDER BY a.starts_at LIMIT 50'
        )->fetchAll();
    }

    public static function pickFor(array $alerts, int $countyId): ?array
    {
        $national = null;
        foreach ($alerts as $a) {
            if ($a['county_id'] !== null && (int) $a['county_id'] === $countyId) {
                return $a;
            }
            if ($a['county_id'] === null && $national === null) {
                $national = $a;
            }
        }
        return $national;
    }

    public static function findActive(int $id): ?array
    {
        $row = Database::query(
            'SELECT * FROM alerts WHERE id = ? AND starts_at <= NOW() AND (ends_at IS NULL OR ends_at > NOW()) LIMIT 1',
            [$id]
        )->fetch();
        return $row ?: null;
    }

    public static function listing(int $limit = 100): array
    {
        return Database::query(
            "SELECT a.*, c.name_fa AS county_name, c.slug AS county_slug, u.name AS creator_name,
                    (SELECT COUNT(*) FROM support_clicks s WHERE s.alert_id = a.id) AS clicks,
                    CASE
                        WHEN a.ends_at IS NOT NULL AND a.ends_at <= NOW() THEN 'ended'
                        WHEN a.starts_at > NOW() THEN 'scheduled'
                        ELSE 'active'
                    END AS status
             FROM alerts a
             LEFT JOIN counties c ON c.id = a.county_id AND c.part_id IS NULL
             LEFT JOIN users u ON u.id = a.created_by
             ORDER BY (a.ends_at IS NOT NULL AND a.ends_at <= NOW()), a.starts_at DESC
             LIMIT " . max(1, min(500, $limit))
        )->fetchAll();
    }

    public static function create(array $data): int
    {
        Database::query(
            'INSERT INTO alerts (county_id, level, title, body, starts_at, ends_at, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$data['county_id'], $data['level'], $data['title'], $data['body'], $data['starts_at'], $data['ends_at'], $data['created_by']]
        );
        return (int) Database::connection()->lastInsertId();
    }

    public static function end(int $id): int
    {
        return Database::query(
            'UPDATE alerts SET ends_at = NOW() WHERE id = ? AND (ends_at IS NULL OR ends_at > NOW())',
            [$id]
        )->rowCount();
    }
}
