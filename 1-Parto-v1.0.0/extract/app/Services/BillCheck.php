<?php
declare(strict_types=1);

namespace App\Services;

final class BillCheck
{
    public const TYPES = [1 => 'آب', 2 => 'برق', 3 => 'گاز', 4 => 'تلفن ثابت', 5 => 'تلفن همراه', 6 => 'عوارض شهرداری', 8 => 'مالیات', 9 => 'جریمهٔ رانندگی'];
    public const POWER_URL = 'https://bargheman.com';

    public static function digits(string $value): string
    {
        $value = strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
        return preg_replace('/[\s\-_\x{200C}\x{200E}\x{200F}\x{2013}\x{2014}]+/u', '', $value) ?? $value;
    }

    public static function cb(string $s): int
    {
        $sum = 0;
        $n = strlen($s);
        for ($i = 0; $i < $n; $i++) {
            $sum += (int) $s[$n - 1 - $i] * (2 + ($i % 6));
        }
        $r = $sum % 11;
        return $r < 2 ? 0 : 11 - $r;
    }

    public static function bill(string $bill): array
    {
        if ($bill === '') {
            return ['error' => 'شناسهٔ قبض را وارد کنید'];
        }
        if (!ctype_digit($bill)) {
            return ['error' => 'شناسهٔ قبض فقط باید رقم باشد'];
        }
        $len = strlen($bill);
        if ($len < 6 || $len > 13) {
            return ['error' => 'شناسهٔ قبض باید ۶ تا ۱۳ رقم باشد'];
        }
        if ((int) $bill[$len - 1] !== self::cb(substr($bill, 0, -1))) {
            return ['error' => 'رقم کنترلی شناسهٔ قبض درست نیست'];
        }
        $type = self::TYPES[(int) $bill[$len - 2]] ?? null;
        if ($type === null) {
            return ['error' => 'نوع قبض از روی این شناسه شناخته نشد'];
        }
        return ['type' => $type, 'is_power' => $bill[$len - 2] === '2'];
    }

    public static function pay(string $pay, ?string $bill): array
    {
        if (!ctype_digit($pay)) {
            return ['error' => 'شناسهٔ پرداخت فقط باید رقم باشد'];
        }
        $len = strlen($pay);
        if ($len < 6 || $len > 13) {
            return ['error' => 'شناسهٔ پرداخت باید ۶ تا ۱۳ رقم باشد'];
        }
        if ((int) $pay[$len - 2] !== self::cb(substr($pay, 0, -2))) {
            return ['error' => 'رقم کنترلی شناسهٔ پرداخت درست نیست'];
        }
        if ($bill !== null && (int) $pay[$len - 1] !== self::cb($bill . substr($pay, 0, -1))) {
            return ['error' => 'شناسهٔ پرداخت با این شناسهٔ قبض جور نیست'];
        }
        $rial = (int) substr($pay, 0, -5) * 1000;
        if ($rial <= 0) {
            return ['error' => 'مبلغ این شناسهٔ پرداخت صفر است'];
        }
        return ['rial' => $rial, 'year' => $pay[$len - 5], 'period' => substr($pay, -4, 2)];
    }

    public static function check(string $bill, string $pay = ''): array
    {
        $bill = self::digits($bill);
        $pay = self::digits($pay);
        $b = self::bill($bill);
        if (isset($b['error'])) {
            return ['ok' => false, 'field' => 'bill', 'error' => $b['error']];
        }
        $out = ['ok' => true, 'type' => $b['type'], 'is_power' => $b['is_power'], 'pay_url' => $b['is_power'] ? self::POWER_URL : null];
        if ($pay === '') {
            return $out + ['amount' => null, 'note' => 'برای دیدن مبلغ و دوره، شناسهٔ پرداخت هم لازم است'];
        }
        $p = self::pay($pay, $bill);
        if (isset($p['error'])) {
            return ['ok' => false, 'field' => 'pay', 'error' => $p['error'], 'type' => $b['type']];
        }
        return $out + ['amount' => ['rial' => $p['rial'], 'toman' => intdiv($p['rial'], 10), 'year' => $p['year'], 'period' => $p['period']]];
    }
}
