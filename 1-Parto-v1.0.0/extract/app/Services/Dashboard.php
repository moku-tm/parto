<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\County;

final class Dashboard
{
    public const TABS = [
        'elec'   => ['برق', 'ti-bolt'],
        'gas'    => ['گاز', 'flame'],
        'air'    => ['هوا و دما', 'ti-temperature'],
        'towns'  => ['شهرستان‌ها', 'pin'],
        'alerts' => ['هشدارها', 'circle-alert'],
    ];

    public static function verdict(array $b, ?array $forecast): array
    {
        $green = $forecast['green'] ?? null;
        $when = $green !== null ? 'از ' . $green['from_text'] . ' تا ' . $green['to_text'] : null;
        $today = $b['green'] ?? null;
        $todayText = $today !== null && empty($today['past']) ? 'از ' . fa_hour((int) $today['from']) . ' تا ' . fa_hour((int) $today['to']) : null;
        $out = match ($b['level']) {
            'green' => [
                'key'   => 'yes',
                'title' => 'زمان مناسبی است',
                'line'  => 'بار شبکهٔ برق ' . $b['name'] . ' عادی است. می‌توانید لباسشویی، ظرفشویی و اتو را روشن کنید.',
                'tint'  => 'c-mint',
                'icon'  => 'circle-check',
            ],
            'yellow' => [
                'key'   => 'wait',
                'title' => 'بهتر است کمی صبر کنید',
                'line'  => $todayText !== null ? 'وسایل پرمصرف را ' . $todayText . ' روشن کنید.' : $b['act'] . '.',
                'tint'  => 'c-peach',
                'icon'  => 'hourglass',
            ],
            default => [
                'key'   => 'no',
                'title' => 'فعلاً روشن نکنید',
                'line'  => 'برق ' . $b['name'] . ' ' . $b['line'] . '. ' . $b['act'] . '.',
                'tint'  => $b['level'] === 'red' ? 'c-rose' : 'c-pink',
                'icon'  => 'circle-alert',
            ],
        };
        return $out + ['when' => $when, 'peak' => $forecast['peak']['text'] ?? null];
    }

    public static function charts(Snapshot $snap, string $slug, ?array $forecast): array
    {
        $out = [];
        $today = self::today($snap, $slug);
        if ($today !== null) {
            $out['today'] = $today;
        }
        $next = self::next($forecast);
        if ($next !== null) {
            $out['next'] = $next;
        }
        $week = self::week($snap);
        if ($week !== null) {
            $out['week'] = $week;
        }
        return $out;
    }

    public static function today(Snapshot $snap, string $slug, ?int $now = null): ?array
    {
        $county = County::findBySlug($slug);
        if ($county === null) {
            return null;
        }
        $now ??= time();
        $sim = $snap->simulator();
        $feed = $snap->hourlyFeed($slug);
        $cap = $sim->countyCapacity($county);
        if ($cap <= 0) {
            return null;
        }
        $day = (int) strtotime(date('Y-m-d 00:00:00', $now));
        $current = (int) date('G', $now);
        $bars = [];
        for ($h = 0; $h < 24; $h++) {
            $ts = $day + $h * 3600;
            $temp = $feed['temp'][date('Y-m-d\\TH', $ts)] ?? null;
            $ratio = null;
            $level = null;
            if ($temp !== null) {
                $load = $sim->countyLoad($county, $ts, (float) $temp);
                $ratio = (int) round($load / $cap * 100);
                $level = Levels::electricity($load, $cap);
            }
            $bars[] = self::bar(fa_digits((string) $h), $ratio, $ratio === null ? '' : fa_digits((string) $ratio) . '٪', fa_hour($h), $level, $h === $current, false);
        }
        return self::pack($bars, 'امروز', 'بار برق امروز ' . $county['name_fa'], 'درصد ظرفیت، ساعت به ساعت از ۰۰:۰۰ تا ۲۳:۰۰', 'برآورد با دمای Open-Meteo', true);
    }

    public static function next(?array $forecast): ?array
    {
        if ($forecast === null || empty($forecast['hours'])) {
            return null;
        }
        $rows = $forecast['hours'];
        $marked = [];
        $green = $forecast['green'] ?? null;
        if ($green !== null) {
            foreach ($rows as $i => $row) {
                if ($row['hour'] === $green['from'] && $row['level'] === $green['level']) {
                    for ($k = 0; $k < (int) $green['hours']; $k++) {
                        $marked[$i + $k] = true;
                    }
                    break;
                }
            }
        }
        $bars = [];
        foreach ($rows as $i => $row) {
            $ratio = $row['ratio'];
            $bars[] = self::bar(
                $i === 0 ? 'الان' : fa_digits((string) $row['hour']),
                $ratio,
                $ratio === null ? '' : fa_digits((string) $ratio) . '٪',
                fa_hour((int) $row['hour']),
                $row['level'],
                $i === 0,
                isset($marked[$i])
            );
        }
        $note = $green !== null ? 'سبزترین بازه از ' . $green['from_text'] . ' تا ' . $green['to_text'] : 'درصد ظرفیت در ۲۴ ساعت پیش رو';
        return self::pack($bars, '۲۴ ساعت آینده', 'بار برق ۲۴ ساعت آینده', $note, 'برآورد با پیش‌بینی دمای Open-Meteo', true);
    }

    public static function week(Snapshot $snap): ?array
    {
        $grid = $snap->sources()['grid'];
        if (empty($grid['real']) || !is_array($grid['history'])) {
            return null;
        }
        $days = array_slice($grid['history'], -7);
        $bars = [];
        $last = count($days) - 1;
        foreach ($days as $i => $d) {
            $ts = (int) strtotime((string) $d['day']);
            $peak = (float) $d['peak'];
            if ($ts <= 0 || $peak <= 0) {
                continue;
            }
            $parts = explode(' ', jdate('long', $ts));
            $bars[] = self::bar($parts[0], $peak, fa_number($peak) . ' مگاوات', fa_weekday($ts) . ' ' . jdate('long', $ts), null, $i === $last, false);
        }
        return self::pack($bars, '۷ روز گذشته', 'اوج مصرف برق کل کشور', 'بیشترین بار روزانهٔ شبکهٔ سراسری، مگاوات', 'IGMC، دادهٔ واقعی', false);
    }

    public static function gasNext(Snapshot $snap, string $slug, ?int $now = null): ?array
    {
        $county = County::findBySlug($slug);
        if ($county === null) {
            return null;
        }
        $now ??= time();
        $sim = $snap->simulator();
        $feed = $snap->hourlyFeed($slug);
        $start = (int) strtotime(date('Y-m-d H:00:00', $now));
        $bars = [];
        for ($i = 0; $i < Forecast::HOURS; $i++) {
            $ts = $start + $i * 3600;
            $temp = $feed['temp'][date('Y-m-d\\TH', $ts)] ?? null;
            $value = null;
            $level = null;
            if ($temp !== null) {
                $value = (int) round($sim->gasPressure($county, $ts, (float) $temp));
                $level = Levels::gas((float) $value);
            }
            $hour = (int) date('G', $ts);
            $bars[] = self::bar($i === 0 ? 'الان' : fa_digits((string) $hour), $value, $value === null ? '' : fa_digits((string) $value) . ' از ۱۰۰', fa_hour($hour), $level, $i === 0, false);
        }
        return self::pack($bars, '۲۴ ساعت آینده', 'شاخص فشار گاز ۲۴ ساعت آینده', 'شاخص ۰ تا ۱۰۰؛ هرچه بالاتر، فشار پایدارتر', 'برآورد با پیش‌بینی دمای Open-Meteo', true);
    }

    public static function countyTabs(array $county, ?array $towns, array $alerts): array
    {
        $tabs = ['elec' => self::TABS['elec'], 'gas' => self::TABS['gas']];
        if (empty($county['temp_demo']) || empty($county['aqi_demo'])) {
            $tabs['air'] = self::TABS['air'];
        }
        if ($towns !== null) {
            $tabs['towns'] = self::TABS['towns'];
        }
        if ($alerts !== []) {
            $tabs['alerts'] = self::TABS['alerts'];
        }
        return $tabs;
    }

    public static function townSummary(array $items): array
    {
        $withTemp = array_values(array_filter($items, fn ($t) => $t['temp'] !== null));
        $withAir = array_values(array_filter($items, fn ($t) => $t['aqi'] !== null));
        usort($withTemp, fn ($a, $b) => $b['temp'] <=> $a['temp']);
        usort($withAir, fn ($a, $b) => $b['aqi'] <=> $a['aqi']);
        return [
            'hot'   => $withTemp[0] ?? null,
            'cold'  => $withTemp !== [] ? $withTemp[count($withTemp) - 1] : null,
            'air'   => $withAir[0] ?? null,
            'count' => count($items),
        ];
    }

    private static function bar(string $label, int|float|null $value, string $text, string $title, ?string $level, bool $current, bool $mark): array
    {
        return ['label' => $label, 'value' => $value, 'text' => $text, 'title' => $title, 'level' => $level, 'cur' => $current, 'mark' => $mark];
    }

    private static function pack(array $bars, string $tab, string $title, string $note, string $source, bool $estimate): ?array
    {
        $values = array_values(array_filter(array_column($bars, 'value'), fn ($v) => $v !== null));
        if (count($values) < 2) {
            return null;
        }
        $max = max($values);
        $peakIndex = 0;
        foreach ($bars as $i => &$bar) {
            $bar['h'] = $bar['value'] === null || $max <= 0 ? 0 : max(6, (int) round($bar['value'] / $max * 100));
            if ($bar['value'] !== null && $bar['value'] == $max && $bars[$peakIndex]['value'] != $max) {
                $peakIndex = $i;
            }
        }
        unset($bar);
        return [
            'tab'      => $tab,
            'title'    => $title,
            'note'     => $note,
            'source'   => $source,
            'estimate' => $estimate,
            'bars'     => $bars,
            'max'      => $bars[$peakIndex]['text'] ?? '',
            'maxAt'    => $bars[$peakIndex]['title'] ?? '',
            'dense'    => count($bars) > 12,
        ];
    }
}
