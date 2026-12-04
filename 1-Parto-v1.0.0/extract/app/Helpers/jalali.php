<?php

if (!function_exists('gregorian_to_jalali')) {
    function gregorian_to_jalali(int $gy, int $gm, int $gd): array
    {
        $gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $gy2 = $gm > 2 ? $gy + 1 : $gy;
        $days = 355666 + 365 * $gy + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) + $gd + $gdm[$gm - 1];
        $jy = -1595 + 33 * intdiv($days, 12053);
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        if ($days < 186) {
            return [$jy, 1 + intdiv($days, 31), 1 + $days % 31];
        }
        return [$jy, 7 + intdiv($days - 186, 30), 1 + ($days - 186) % 30];
    }
}

if (!function_exists('jalali_months')) {
    function jalali_months(): array
    {
        return [1 => 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
    }
}

if (!function_exists('jdate')) {
    function jdate(string $format = 'short', int|string|null $ts = null): string
    {
        $ts = $ts === null ? time() : (is_numeric($ts) ? (int) $ts : (int) strtotime((string) $ts));
        [$y, $m, $d] = gregorian_to_jalali((int) date('Y', $ts), (int) date('n', $ts), (int) date('j', $ts));
        $out = match ($format) {
            'long'     => $d . ' ' . jalali_months()[$m] . ' ' . $y,
            'time'     => date('H:i', $ts),
            'datetime' => $d . ' ' . jalali_months()[$m] . ' ' . $y . '، ' . date('H:i', $ts),
            default    => sprintf('%04d/%02d/%02d', $y, $m, $d),
        };
        return fa_digits($out);
    }
}

if (!function_exists('jalali_to_gregorian')) {
    function jalali_to_gregorian(int $jy, int $jm, int $jd): array
    {
        $jy += 1595;
        $days = -355668 + 365 * $jy + intdiv($jy, 33) * 8 + intdiv(($jy % 33) + 3, 4) + $jd
            + ($jm < 7 ? ($jm - 1) * 31 : (($jm - 7) * 30) + 186);
        $gy = 400 * intdiv($days, 146097);
        $days %= 146097;
        if ($days > 36524) {
            $gy += 100 * intdiv(--$days, 36524);
            $days %= 36524;
            if ($days >= 365) {
                $days++;
            }
        }
        $gy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $gy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        $gd = $days + 1;
        $leap = ($gy % 4 === 0 && $gy % 100 !== 0) || $gy % 400 === 0;
        $monthDays = [0, 31, $leap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        for ($gm = 1; $gm <= 12 && $gd > $monthDays[$gm]; $gm++) {
            $gd -= $monthDays[$gm];
        }
        return [$gy, $gm, $gd];
    }
}

if (!function_exists('parse_jalali_date')) {
    function parse_jalali_date(?string $value): ?string
    {
        $value = trim(en_digits((string) $value));
        if (!preg_match('#^(1[34]\d{2})[/\-.](\d{1,2})[/\-.](\d{1,2})$#', $value, $m)) {
            return null;
        }
        [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        if ($mo < 1 || $mo > 12 || $d < 1 || $d > ($mo <= 6 ? 31 : 30)) {
            return null;
        }
        [$gy, $gm, $gd] = jalali_to_gregorian($y, $mo, $d);
        return sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
    }
}

if (!function_exists('jalali_input')) {
    function jalali_input(?string $gregorian): string
    {
        if ($gregorian === null || $gregorian === '') {
            return '';
        }
        return jdate('short', $gregorian);
    }
}

if (!function_exists('miladi_date')) {
    function miladi_date(int|string|null $ts = null): string
    {
        $ts = $ts === null ? time() : (is_numeric($ts) ? (int) $ts : (int) strtotime((string) $ts));
        $months = [1 => 'ژانویه', 'فوریه', 'مارس', 'آوریل', 'مه', 'ژوئن', 'ژوئیه', 'اوت', 'سپتامبر', 'اکتبر', 'نوامبر', 'دسامبر'];
        return fa_digits(date('j', $ts) . ' ' . $months[(int) date('n', $ts)] . ' ' . date('Y', $ts));
    }
}
