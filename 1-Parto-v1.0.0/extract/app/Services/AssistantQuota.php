<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Setting;

/** سقف روزانهٔ پیام دستیار برای هر کاربر (رایگان، بدون نیاز به اشتراک) */
final class AssistantQuota
{
    public static function limit(): int
    {
        try {
            return max(1, min(1000, (int) Setting::value('assistant_daily_limit', '30')));
        } catch (\Throwable) {
            return 30;
        }
    }

    public static function used(int $userId): int
    {
        try {
            return (int) Database::query('SELECT used FROM assistant_usage WHERE user_id = ? AND day = CURDATE()', [$userId])->fetchColumn();
        } catch (\Throwable) {
            return 0;
        }
    }

    public static function remaining(int $userId): int
    {
        return max(0, self::limit() - self::used($userId));
    }

    /** یک پیام کم می‌کند؛ اگر سقف پر شده باشد false برمی‌گرداند */
    public static function take(int $userId): bool
    {
        $stmt = Database::query(
            'INSERT INTO assistant_usage (user_id, day, used) VALUES (?, CURDATE(), 1)
             ON DUPLICATE KEY UPDATE used = IF(used < ?, used + 1, used)',
            [$userId, self::limit()]
        );
        // ۱ = ردیف تازه، ۲ = یکی اضافه شد، ۰ = سقف پر بود و چیزی عوض نشد
        return $stmt->rowCount() > 0;
    }

    public static function giveBack(int $userId): void
    {
        Database::query('UPDATE assistant_usage SET used = GREATEST(used - 1, 0) WHERE user_id = ? AND day = CURDATE()', [$userId]);
    }
}
