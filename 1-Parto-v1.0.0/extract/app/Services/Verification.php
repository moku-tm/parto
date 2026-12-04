<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/** مدارک شناسایی نقش‌های تخصصی؛ بدون ارسال مدرک تا ۲۴ ساعت، حساب غیرفعال می‌شود */
final class Verification
{
    public const HOURS = 24;
    public const MAX_BYTES = 5 * 1024 * 1024;
    public const TYPES = [
        'national_card' => 'کارت ملی',
        'staff_card'    => 'کارت شناسایی سازمانی',
        'letter'        => 'معرفی‌نامه یا حکم کارگزینی',
        'license'       => 'پروانه یا مجوز فعالیت',
    ];
    public const MIMES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
    public const LABELS = [
        'none'     => 'ارسال نشده',
        'pending'  => 'در انتظار بررسی',
        'approved' => 'تأیید شده',
        'rejected' => 'رد شده',
    ];

    public static function required(?array $user): bool
    {
        return Subscription::isStaff($user);
    }

    public static function deadline(?array $user): ?int
    {
        return !empty($user['doc_deadline']) ? strtotime((string) $user['doc_deadline']) : null;
    }

    /** مدرکی نفرستاده (یا ردشده) و مهلت گذشته است */
    public static function locked(?array $user): bool
    {
        if (!self::required($user) || !in_array($user['doc_status'] ?? 'none', ['none', 'rejected'], true)) {
            return false;
        }
        $deadline = self::deadline($user);
        return $deadline !== null && $deadline < time();
    }

    /** مدرک هنوز لازم است (ارسال‌نشده یا ردشده) */
    public static function due(?array $user): bool
    {
        return self::required($user) && in_array($user['doc_status'] ?? 'none', ['none', 'rejected'], true);
    }

    public static function hoursLeft(?array $user): int
    {
        $deadline = self::deadline($user);
        return $deadline === null ? self::HOURS : max(0, (int) ceil(($deadline - time()) / 3600));
    }

    public static function newDeadline(): string
    {
        return date('Y-m-d H:i:s', time() + self::HOURS * 3600);
    }

    public static function dir(): string
    {
        $dir = BASE_PATH . '/storage/docs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
            @file_put_contents($dir . '/.htaccess', "Require all denied\n");
        }
        return $dir;
    }

    public static function pendingCount(): int
    {
        try {
            return (int) Database::query("SELECT COUNT(*) FROM users WHERE doc_status = 'pending'")->fetchColumn();
        } catch (\Throwable) {
            return 0;
        }
    }
}
