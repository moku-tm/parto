<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use App\Models\Setting;

/** درگاه زرین‌پال، نسخهٔ ۴ (مبلغ‌ها به ریال) */
final class Zarinpal
{
    public static function merchant(): string
    {
        return trim((string) Setting::value('zarinpal_merchant', ''));
    }

    public static function sandbox(): bool
    {
        return Setting::value('zarinpal_sandbox', '0') === '1';
    }

    public static function ready(): bool
    {
        return self::sandbox() || preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', self::merchant()) === 1;
    }

    private static function host(): string
    {
        return self::sandbox() ? 'https://sandbox.zarinpal.com' : 'https://payment.zarinpal.com';
    }

    private static function merchantId(): string
    {
        $m = self::merchant();
        return $m !== '' ? $m : (self::sandbox() ? '00000000-0000-0000-0000-000000000000' : '');
    }

    /** @return array{ok: bool, authority?: string, error?: string} */
    public static function request(int $amountRial, string $description, string $callback, array $meta = []): array
    {
        $payload = [
            'merchant_id'  => self::merchantId(),
            'amount'       => $amountRial,
            'currency'     => 'IRR',
            'description'  => $description,
            'callback_url' => $callback,
        ];
        $meta = array_filter($meta, fn ($v) => $v !== null && $v !== '');
        if ($meta !== []) {
            $payload['metadata'] = $meta;
        }
        try {
            $res = HttpClient::postJson(self::host() . '/pg/v4/payment/request.json', $payload, 20);
        } catch (\Throwable $e) {
            Logger::warning('zarinpal request failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'اتصال به درگاه برقرار نشد. چند لحظه بعد دوباره تلاش کنید.'];
        }
        $code = (int) ($res['data']['code'] ?? 0);
        $authority = (string) ($res['data']['authority'] ?? '');
        if ($code === 100 && $authority !== '') {
            return ['ok' => true, 'authority' => $authority];
        }
        Logger::warning('zarinpal request rejected: ' . json_encode($res['errors'] ?? $res, JSON_UNESCAPED_UNICODE));
        return ['ok' => false, 'error' => self::message((int) ($res['errors']['code'] ?? $code))];
    }

    public static function startUrl(string $authority): string
    {
        return self::host() . '/pg/StartPay/' . rawurlencode($authority);
    }

    /** @return array{ok: bool, code: int, ref_id?: string, card_pan?: string, error?: string} */
    public static function verify(int $amountRial, string $authority): array
    {
        try {
            $res = HttpClient::postJson(self::host() . '/pg/v4/payment/verify.json', [
                'merchant_id' => self::merchantId(),
                'amount'      => $amountRial,
                'authority'   => $authority,
            ], 20);
        } catch (\Throwable $e) {
            Logger::warning('zarinpal verify failed: ' . $e->getMessage());
            return ['ok' => false, 'code' => 0, 'error' => 'تأیید پرداخت انجام نشد. اگر مبلغ کم شده، تا ۷۲ ساعت به حسابتان برمی‌گردد.'];
        }
        $code = (int) ($res['data']['code'] ?? ($res['errors']['code'] ?? 0));
        if ($code === 100 || $code === 101) {
            return [
                'ok'       => true,
                'code'     => $code,
                'ref_id'   => (string) ($res['data']['ref_id'] ?? ''),
                'card_pan' => (string) ($res['data']['card_pan'] ?? ''),
            ];
        }
        return ['ok' => false, 'code' => $code, 'error' => self::message($code)];
    }

    public static function message(int $code): string
    {
        return match ($code) {
            -9      => 'اطلاعات پرداخت معتبر نیست.',
            -10     => 'کد پذیرنده یا آدرس سایت در زرین‌پال تأیید نشده است.',
            -11     => 'درگاه پرداخت غیرفعال است.',
            -12     => 'تلاش‌ها بیش از حد بود. کمی بعد دوباره تلاش کنید.',
            -50     => 'مبلغ پرداخت‌شده با مبلغ سفارش یکی نیست.',
            -51     => 'پرداخت ناموفق بود. اگر مبلغ کم شده، تا ۷۲ ساعت به حسابتان برمی‌گردد.',
            -54     => 'این پرداخت معتبر نیست.',
            default => 'پرداخت انجام نشد. دوباره تلاش کنید.',
        };
    }
}
