<?php

if (!function_exists('icon')) {
    function icon(string $id, string $size = 'md'): string
    {
        $parts = preg_split('/\s+/', trim($size)) ?: [];
        $classes = ['icon'];
        foreach ($parts as $p) {
            if ($p === '' || $p === 'icon') {
                continue;
            }
            $classes[] = in_array($p, ['xs', 'sm', 'md', 'lg', 'xl'], true) ? 'icon-' . $p : $p;
        }
        return '<svg class="' . e(implode(' ', array_unique($classes))) . '" aria-hidden="true" focusable="false"><use href="'
            . e(asset('icons/icons.svg')) . '#' . e($id) . '"></use></svg>';
    }
}

if (!function_exists('icon_state')) {
    function icon_state(string $outline, string $fill, bool $active, string $size = 'md'): string
    {
        return '<span class="ic-swap" aria-hidden="true">' . icon($outline, $size) . icon($fill, $size) . '</span>';
    }
}

if (!function_exists('count_up')) {
    function count_up(int|float $value, int $decimals = 0): string
    {
        return '<span data-count="' . e((string) round($value, $decimals)) . '" data-dec="' . $decimals . '">'
            . e(fa_number($value, $decimals)) . '</span>';
    }
}

if (!function_exists('level_label')) {
    function level_label(string $level): string
    {
        return [
            'green'  => 'پایدار',
            'yellow' => 'احتیاط',
            'orange' => 'هشدار',
            'red'    => 'بحرانی',
        ][$level] ?? 'نامشخص';
    }
}

if (!function_exists('greeting')) {
    function greeting(?int $hour = null): string
    {
        $h = $hour ?? (int) date('G');
        return match (true) {
            $h >= 5 && $h < 12  => 'صبح بخیر',
            $h >= 12 && $h < 15 => 'ظهر بخیر',
            $h >= 15 && $h < 19 => 'عصر بخیر',
            default             => 'شب بخیر',
        };
    }
}

if (!function_exists('sparkline')) {
    function sparkline(array $values, string $class = 'spark'): string
    {
        $values = array_values(array_map('floatval', $values));
        $n = count($values);
        if ($n < 2) {
            $values = [0, 0];
            $n = 2;
        }
        $min = min($values);
        $max = max($values);
        $range = $max - $min ?: 1;
        $pts = [];
        foreach ($values as $i => $v) {
            $x = round(100 - $i / ($n - 1) * 100, 2);
            $y = round(28 - (($v - $min) / $range) * 24, 2);
            $pts[] = "{$x},{$y}";
        }
        return '<svg class="' . e($class) . '" viewBox="0 0 100 32" preserveAspectRatio="none" aria-hidden="true">'
            . '<polyline points="' . implode(' ', $pts) . '" fill="none" vector-effect="non-scaling-stroke"/></svg>';
    }
}

if (!function_exists('time_ago')) {
    function time_ago(int|string $ts): string
    {
        $ts = is_numeric($ts) ? (int) $ts : (int) strtotime((string) $ts);
        $diff = max(0, time() - $ts);
        $text = match (true) {
            $diff < 60    => 'همین الان',
            $diff < 3600  => intdiv($diff, 60) . ' دقیقه پیش',
            $diff < 86400 => intdiv($diff, 3600) . ' ساعت پیش',
            default       => intdiv($diff, 86400) . ' روز پیش',
        };
        return fa_digits($text);
    }
}

if (!function_exists('initial')) {
    function initial(string $name): string
    {
        return mb_substr(trim($name) ?: 'پ', 0, 1);
    }
}

if (!function_exists('sky_word')) {
    function sky_word(string $level): string
    {
        return ['green' => 'عادی', 'yellow' => 'مراقب', 'orange' => 'پیک', 'red' => 'بحران'][$level] ?? 'عادی';
    }
}

if (!function_exists('sky_line')) {
    function sky_line(string $level): string
    {
        return [
            'green'  => 'در وضعیت عادی است',
            'yellow' => 'پرمصرف‌تر از معمول است',
            'orange' => 'نزدیک اوج مصرف است',
            'red'    => 'در وضعیت بحرانی است',
        ][$level] ?? 'در وضعیت عادی است';
    }
}

if (!function_exists('act_line')) {
    function act_line(string $level): string
    {
        return [
            'green'  => 'زمان مناسبی برای لباسشویی و ظرفشویی است',
            'yellow' => 'چراغ‌های اضافه را خاموش کنید',
            'orange' => 'دمای بخاری یا کولر را ۲ درجه تنظیم کنید',
            'red'    => 'تا یک ساعت وسایل پرمصرف را روشن نکنید',
        ][$level] ?? '';
    }
}

if (!function_exists('aqi_word')) {
    function aqi_word(string $level): string
    {
        return ['green' => 'خوب', 'yellow' => 'متوسط', 'orange' => 'ناسالم برای حساس‌ها', 'red' => 'ناسالم'][$level] ?? 'متوسط';
    }
}

if (!function_exists('aqi_line')) {
    function aqi_line(string $level): string
    {
        return [
            'green'  => 'هوا خوبه، پنجره رو باز کن',
            'yellow' => 'برای بیشتر آدم‌ها مشکلی نیست',
            'orange' => 'سالمندها و بچه‌ها بیرون کمتر بمونن',
            'red'    => 'بیرون رفتن رو کم کن و ماسک بزن',
        ][$level] ?? '';
    }
}

if (!function_exists('hour_icon')) {
    function hour_icon(string $level, int $hour): string
    {
        $night = $hour >= 19 || $hour < 6;
        return match ($level) {
            'green'  => $night ? 'ti-moon-stars' : 'ti-sun',
            'yellow' => 'ti-cloud',
            'orange' => 'ti-sunset-2',
            default  => 'ti-cloud-storm',
        };
    }
}

if (!function_exists('ring')) {
    function ring(float $pct, string $level, string $size = 'md'): string
    {
        $pct = max(0, min(100, $pct));
        $r = 42;
        $c = 2 * M_PI * $r;
        $off = $c * (1 - $pct / 100);
        return '<svg class="ring ring-' . e($size) . '" viewBox="0 0 100 100" aria-hidden="true" data-level="' . e($level) . '">'
            . '<circle class="ring-track" cx="50" cy="50" r="' . $r . '"/>'
            . '<circle class="ring-bar" cx="50" cy="50" r="' . $r . '" pathLength="100" stroke-dasharray="100" stroke-dashoffset="'
            . e((string) round(100 - $pct, 2)) . '" data-ring="' . e((string) round($pct, 2)) . '"/></svg>';
    }
}

if (!function_exists('fa_hour')) {
    function fa_hour(int $h): string
    {
        return fa_digits(sprintf('%02d:00', $h % 24));
    }
}

if (!function_exists('sky_layers')) {
    function sky_layers(string $level, ?int $hour = null, bool $local = false): string
    {
        $hour ??= (int) date('G');
        $min = (int) date('i');
        $t = $hour + $min / 60;
        $day = $t >= 6 && $t < 19;
        $p = $day ? ($t - 6) / 13 : fmod($t - 19 + 24, 24) / 11;
        $x = round(85 - 70 * $p, 1);
        $y = round(30 - 22 * sin($p * M_PI), 1);
        $html = '<div class="sky' . ($local ? ' is-local' : '') . '" data-sky="' . e($level) . '" aria-hidden="true">';
        foreach (['green', 'yellow', 'orange', 'red'] as $l) {
            $html .= '<div class="sky-layer sky-' . $l . ($l === $level ? ' is-on' : '') . '"></div>';
        }
        $html .= '<div class="sky-orb ' . ($day ? 'is-sun' : 'is-moon') . '" style="--ox:' . $x . '%;--oy:' . $y . '%"></div>';
        $html .= '<div class="sky-veil"></div></div>';
        return $html;
    }
}

if (!function_exists('fresh_note')) {
    function fresh_note(array $source): string
    {
        if (empty($source['real']) || empty($source['at'])) {
            return 'در انتظار دادهٔ زنده';
        }
        return 'به‌روزرسانی ' . time_ago((int) $source['at']);
    }
}

if (!function_exists('grid_basis_line')) {
    function grid_basis_line(array $grid): string
    {
        if (empty($grid['real']) || empty($grid['date'])) {
            return 'برآورد بر پایهٔ دادهٔ واقعی شبکهٔ سراسری';
        }
        return 'برآورد بر پایهٔ دادهٔ واقعی شبکهٔ سراسری، پیک ' . jdate('long', (string) $grid['date']) . ': '
            . fa_number((float) $grid['peak']) . ' مگاوات';
    }
}

if (!function_exists('hi')) {
    function hi(string $id, string $class = ''): string
    {
        $ref = str_starts_with($id, 'ti-') || str_starts_with($id, 'ri-') ? $id : 'i-' . $id;
        return '<svg class="ic' . ($class !== '' ? ' ' . e($class) : '') . '" aria-hidden="true" focusable="false"><use href="'
            . e(asset('icons/icons.svg')) . '#' . e($ref) . '"></use></svg>';
    }
}

if (!function_exists('level_tint')) {
    function level_tint(?string $level): string
    {
        return ['green' => 'c-mint', 'yellow' => 'c-peach', 'orange' => 'c-pink', 'red' => 'c-rose'][$level ?? ''] ?? 'c-lavender';
    }
}

if (!function_exists('fa_weekday')) {
    function fa_weekday(?int $ts = null): string
    {
        return ['یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه', 'شنبه'][(int) date('w', $ts ?? time())];
    }
}

