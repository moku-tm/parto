<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Payment extends Model
{
    protected static string $table = 'payments';
    protected static array $fillable = ['user_id', 'plan_id', 'plan_title', 'days', 'amount', 'authority', 'status', 'ref_id', 'card_pan', 'message', 'paid_at'];

    public static function recent(int $limit = 50): array
    {
        return Database::query(
            'SELECT p.*, u.name AS user_name, u.email AS user_email FROM payments p LEFT JOIN users u ON u.id = p.user_id ORDER BY p.id DESC LIMIT ' . max(1, $limit)
        )->fetchAll();
    }

    public static function forUser(int $userId, int $limit = 10): array
    {
        return self::where(['user_id' => $userId], 'id DESC', $limit);
    }

    public static function totals(): array
    {
        $row = Database::query(
            "SELECT COUNT(*) AS n, COALESCE(SUM(amount), 0) AS sum,
                    COALESCE(SUM(CASE WHEN paid_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN amount ELSE 0 END), 0) AS month
             FROM payments WHERE status = 'paid'"
        )->fetch();
        return ['count' => (int) ($row['n'] ?? 0), 'sum' => (int) ($row['sum'] ?? 0), 'month' => (int) ($row['month'] ?? 0)];
    }
}
