<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Dataset extends Model
{
    public const KINDS = ['peaks', 'weather', 'normals', 'model'];

    protected static string $table = 'datasets';
    protected static array $fillable = ['kind', 'file_name', 'source', 'fetched_at', 'rows_added', 'rows_updated', 'rows_skipped', 'meta', 'user_id'];

    public static function recent(int $limit = 20, ?string $kind = null): array
    {
        $sql = 'SELECT d.*, u.name AS user_name FROM datasets d LEFT JOIN users u ON u.id = d.user_id';
        $params = [];
        if ($kind !== null) {
            $sql .= ' WHERE d.kind = ?';
            $params[] = $kind;
        }
        $sql .= ' ORDER BY d.id DESC LIMIT ' . max(1, min(200, $limit));
        return Database::query($sql, $params)->fetchAll();
    }

    public static function latestByKind(): array
    {
        $rows = Database::query(
            'SELECT d.* FROM datasets d JOIN (SELECT kind, MAX(id) AS id FROM datasets GROUP BY kind) m ON m.id = d.id'
        )->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $out[$row['kind']] = $row;
        }
        return $out;
    }

    public static function sourcesFor(string $kind): array
    {
        return Database::query(
            'SELECT source, MAX(fetched_at) AS fetched_at, COUNT(*) AS uploads FROM datasets WHERE kind = ? GROUP BY source ORDER BY fetched_at DESC',
            [$kind]
        )->fetchAll();
    }
}
