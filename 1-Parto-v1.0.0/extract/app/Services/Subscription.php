<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Setting;

/** دورهٔ آزمایشی، اشتراک و نقش کاربر؛ اشتراک فقط برای نقش‌های تخصصی معنا دارد */
final class Subscription
{
    public const JOBS = [
        'electricity' => ['مدیر برق', 'ti-bolt'],
        'gas'         => ['مدیر گاز', 'flame'],
        'energy'      => ['کارشناس انرژی', 'gauge'],
        'facility'    => ['مدیر ساختمان یا مجموعه', 'house'],
        'citizen'     => ['شهروند', 'user'],
    ];

    public static function enabled(): bool
    {
        return self::setting('sub_enabled', '1') === '1';
    }

    public static function trialDays(): int
    {
        return max(0, min(90, (int) self::setting('trial_days', '3')));
    }

    /** کاربر با نقش تخصصی (غیر از شهروند و مدیر سامانه) */
    public static function isStaff(?array $user): bool
    {
        return $user !== null && ($user['role'] ?? '') !== 'admin' && ($user['job'] ?? 'citizen') !== 'citizen' && isset(self::JOBS[$user['job'] ?? '']);
    }

    public static function jobLabel(?string $job): string
    {
        return self::JOBS[$job ?? ''][0] ?? self::JOBS['citizen'][0];
    }

    /** @return array{active: bool, kind: string, ends: ?int, daysLeft: int} */
    public static function status(?array $user): array
    {
        if ($user === null) {
            return ['active' => false, 'kind' => 'guest', 'ends' => null, 'daysLeft' => 0];
        }
        if (($user['role'] ?? '') === 'admin') {
            return ['active' => true, 'kind' => 'admin', 'ends' => null, 'daysLeft' => 0];
        }
        if (!self::isStaff($user)) {
            return ['active' => true, 'kind' => 'free', 'ends' => null, 'daysLeft' => 0];
        }
        $now = time();
        $sub = !empty($user['sub_ends_at']) ? strtotime((string) $user['sub_ends_at']) : 0;
        $trial = !empty($user['trial_ends_at']) ? strtotime((string) $user['trial_ends_at']) : 0;
        if ($sub > $now) {
            return ['active' => true, 'kind' => 'sub', 'ends' => $sub, 'daysLeft' => (int) ceil(($sub - $now) / 86400)];
        }
        if ($trial > $now) {
            return ['active' => true, 'kind' => 'trial', 'ends' => $trial, 'daysLeft' => (int) ceil(($trial - $now) / 86400)];
        }
        return ['active' => !self::enabled(), 'kind' => 'expired', 'ends' => $sub ?: ($trial ?: null), 'daysLeft' => 0];
    }

    public static function trialEnd(): string
    {
        return date('Y-m-d H:i:s', time() + self::trialDays() * 86400);
    }

    /** اشتراک را از پایان فعلی (یا از الان) جلو می‌برد */
    public static function extend(int $userId, int $days): void
    {
        Database::query(
            'UPDATE users SET sub_ends_at = DATE_ADD(GREATEST(COALESCE(sub_ends_at, NOW()), NOW()), INTERVAL ? DAY) WHERE id = ?',
            [max(1, $days), $userId]
        );
    }

    private static function setting(string $key, string $default): string
    {
        try {
            return (string) Setting::value($key, $default);
        } catch (\Throwable) {
            return $default;
        }
    }
}
