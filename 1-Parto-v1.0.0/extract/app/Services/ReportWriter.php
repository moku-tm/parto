<?php
declare(strict_types=1);

namespace App\Services;

final class ReportWriter
{
    private const OPENING = [
        'red'    => 'هشدار: شبکهٔ برق کشور زیر فشار شدید است؛ بار برآوردی به %s ظرفیت رسیده.',
        'orange' => 'شبکهٔ برق امروز پرفشار است؛ بار برآوردی %s ظرفیت است.',
        'yellow' => 'شبکهٔ برق کمی شلوغ است؛ بار برآوردی %s ظرفیت است.',
        'green'  => 'شبکهٔ برق و گاز آرام است؛ بار برآوردی %s ظرفیت است.',
    ];

    private const ASK = [
        'red'    => 'لطفاً تا پایان ساعت اوج، وسایل پرمصرف را خاموش کنید.',
        'orange' => 'با جابه‌جا کردن کارهای پرمصرف به بعد از ساعت اوج کمک کنید.',
        'yellow' => 'کارهای پرمصرف را تا جای ممکن به ساعت‌های خلوت ببرید.',
        'green'  => 'برای روزهای شلوغ همراه بمانید.',
    ];

    private const OUTLOOK = [
        'red'    => 'وضعیت شبکه بحرانی است و اقدام فوری برای مدیریت مصرف، اطلاع‌رسانی عمومی و هماهنگی با استان‌های پرفشار پیشنهاد می‌شود.',
        'orange' => 'وضعیت شبکه در سطح هشدار است و پایش ساعت‌به‌ساعت استان‌های پرفشار و آماده‌سازی هشدار عمومی پیشنهاد می‌شود.',
        'yellow' => 'وضعیت شبکه نیازمند احتیاط است و ادامهٔ پایش و یادآوری ساعت‌های اوج به شهروندان پیشنهاد می‌شود.',
        'green'  => 'وضعیت شبکه پایدار است و اقدام ویژه‌ای لازم نیست؛ ادامهٔ اطلاع‌رسانی برای حفظ مشارکت پیشنهاد می‌شود.',
    ];

    public static function level(array $report): string
    {
        $level = $report['grid']['state']['level'] ?? 'green';
        $levels = $report['grid']['levels'] ?? [];
        if (($levels['red'] ?? 0) > 0) {
            $level = Levels::worst($level, 'orange');
        } elseif (($levels['orange'] ?? 0) > 0) {
            $level = Levels::worst($level, 'yellow');
        }
        return $level;
    }

    public static function notice(array $report, string $siteUrl): string
    {
        $grid = $report['grid'];
        $people = $report['people'];
        if ($grid['empty']) {
            return implode("\n", [
                'گزارش وضعیت شبکه هنوز آماده نیست.',
                $people['support'] > 0 ? fa_number($people['support']) . ' نفر در این بازه با «من همراهم» همراه شدند.' : 'با «من همراهم» در کاهش مصرف ساعت اوج همراه شوید.',
                'وضعیت استان خود را ببینید: ' . $siteUrl,
            ]);
        }
        $level = self::level($report);
        $lines = [sprintf(self::OPENING[$level], self::pct($grid['state']['ratio']))];
        if ($level === 'green') {
            if ($grid['hottest'] && $grid['coldest']) {
                $lines[] = 'دمای استان‌ها از ' . self::deg($grid['coldest']['temp']) . ' در ' . $grid['coldest']['name'] . ' تا ' . self::deg($grid['hottest']['temp']) . ' در ' . $grid['hottest']['name'] . ' است.';
            }
        } else {
            $lines[] = 'بیشترین فشار: ' . self::names($grid['topElec']) . '. ' . self::ASK[$level];
        }
        $lines[] = $people['support'] > 0
            ? fa_number($people['support']) . ' نفر در این بازه با «من همراهم» همراه شدند؛ شما هم بپیوندید.'
            : 'با «من همراهم» اولین همراه این روزها باشید.';
        $lines[] = 'وضعیت استان خود را ببینید: ' . $siteUrl;
        return implode("\n", array_slice($lines, 0, 4));
    }

    public static function official(array $report): string
    {
        $grid = $report['grid'];
        $people = $report['people'];
        $range = $report['range'];
        $at = (int) $report['generated'];
        $out = [];
        $out[] = 'گزارش وضعیت شبکهٔ انرژی و مشارکت مردمی';
        $out[] = 'بازهٔ گزارش: ' . $range->label() . "\n" . 'تاریخ تهیه: ' . jdate('datetime', $at) . ' (' . miladi_date($at) . ')، به وقت تهران';

        if ($grid['empty']) {
            $out[] = 'دادهٔ استان‌ها برای ارزیابی وضعیت شبکه در دسترس نیست.';
        } else {
            $level = self::level($report);
            $state = $grid['state'];
            $p = 'بر پایهٔ برآورد سامانهٔ پرتو، بار شبکهٔ برق کشور در زمان تهیهٔ این گزارش حدود ' . fa_number($state['load'])
                . ' مگاوات، معادل ' . self::pct($state['ratio']) . ' ظرفیت برآوردی است و وضعیت کلی در سطح «' . level_label($level) . '» ارزیابی می‌شود.';
            $p .= ' ' . self::peakSentence($grid);
            $out[] = $p;

            $counts = [];
            foreach (['red' => 'قرمز', 'orange' => 'نارنجی', 'yellow' => 'زرد'] as $key => $label) {
                if (($grid['levels'][$key] ?? 0) > 0) {
                    $counts[] = fa_number($grid['levels'][$key]) . ' استان در سطح ' . $label;
                }
            }
            $p = 'استان‌های ' . self::names($grid['topElec'], 'ratio') . ' بیشترین درصد بهره‌برداری از ظرفیت برق و استان‌های '
                . self::names($grid['lowGas'], 'gas') . ' کمترین شاخص فشار گاز را دارند (هر دو برآورد).';
            $p .= $counts === [] ? ' هیچ استانی بالاتر از سطح سبز نیست.' : ' در مجموع ' . self::join($counts) . ' قرار دارند.';
            $out[] = $p;

            $w = [];
            if ($grid['hottest'] && $grid['coldest']) {
                $w[] = 'گرم‌ترین استان ' . $grid['hottest']['name'] . ' با ' . self::deg($grid['hottest']['temp']) . self::src($grid['hottest'], 'temp_demo')
                    . ' و سردترین استان ' . $grid['coldest']['name'] . ' با ' . self::deg($grid['coldest']['temp']) . self::src($grid['coldest'], 'temp_demo') . ' است.';
            }
            if ($grid['worstAir']) {
                $w[] = 'بدترین کیفیت هوا در ' . $grid['worstAir']['name'] . ' با شاخص ' . fa_number($grid['worstAir']['aqi'])
                    . ' در سطح «' . level_label(Levels::air((int) $grid['worstAir']['aqi'])) . '»' . self::src($grid['worstAir'], 'aqi_demo') . ' ثبت شده است.';
            }
            if ($w !== []) {
                $out[] = implode(' ', $w);
            }
        }

        $p = 'در این بازه ' . fa_number($people['visitors']) . ' بازدیدکنندهٔ یکتا از پرتو استفاده کرده‌اند، '
            . fa_number($people['support']) . ' همراهی «من همراهم» ثبت شده و ' . fa_number($people['surveys']) . ' پاسخ نظرسنجی دریافت شده است.';
        if ($people['surveys'] > 0) {
            $p .= ' میانگین تمایل به معرفی پرتو ' . fa_number($people['recommend'], 1) . ' از ۵ است.';
            $shift = self::shiftShare($people['breakdown']);
            if ($shift !== null) {
                $p .= ' ' . fa_digits((string) $shift) . '٪ پاسخ‌دهندگان گفته‌اند کارهای پرمصرف را حتماً یا احتمالاً به ساعت‌های خلوت می‌برند.';
            }
        }
        if ($people['byCounty'] !== []) {
            $p .= ' بیشترین همراهی از استان ' . $people['byCounty'][0]['label'] . ' با ' . fa_number($people['byCounty'][0]['value']) . ' همراه بوده است.';
        }
        $out[] = $p;

        $alerts = $people['alerts'];
        $out[] = $alerts === []
            ? 'در این بازه هشدار عمومی صادر نشده است.'
            : 'در این بازه ' . fa_number(count($alerts)) . ' هشدار عمومی فعال بوده که در مجموع ' . fa_number(array_sum(array_column($alerts, 'clicks'))) . ' نفر به آن‌ها پیوسته‌اند.';

        if (!$grid['empty']) {
            $out[] = 'جمع‌بندی: ' . self::OUTLOOK[self::level($report)];
        }
        $out[] = 'سامانهٔ پرتو';
        return implode("\n\n", $out);
    }

    private static function peakSentence(array $grid): string
    {
        $peak = $grid['peak'];
        if ($peak !== null) {
            return 'بیشینهٔ پیک ثبت‌شدهٔ کشور در این بازه ' . fa_number((float) $peak['peak_mw']) . ' مگاوات در ' . jdate('long', $peak['day'])
                . ($peak['peak_time'] ? ' ساعت ' . fa_digits(substr((string) $peak['peak_time'], 0, 5)) : '')
                . ' بوده است (منبع: ' . ($peak['source'] ?: 'igmc.ir') . ').';
        }
        $latest = $grid['latestPeak'];
        if ($latest !== null) {
            return 'در این بازه پیک واقعی ثبت نشده و آخرین پیک ثبت‌شده ' . fa_number((float) $latest['peak_mw']) . ' مگاوات در ' . jdate('long', $latest['day'])
                . ' است (منبع: ' . ($latest['source'] ?: 'igmc.ir') . ').';
        }
        return 'پیک واقعی کشور هنوز ثبت نشده است.';
    }

    private static function shiftShare(array $breakdown): ?int
    {
        foreach ($breakdown as $block) {
            if ($block['name'] !== 'shift') {
                continue;
            }
            $total = array_sum(array_column($block['items'], 'value'));
            if ($total === 0) {
                return null;
            }
            $yes = 0;
            foreach ($block['items'] as $i => $item) {
                if ($i < 2) {
                    $yes += $item['value'];
                }
            }
            return (int) round($yes / $total * 100);
        }
        return null;
    }

    private static function names(array $rows, ?string $metric = null): string
    {
        $parts = array_map(function ($row) use ($metric) {
            return match ($metric) {
                'ratio' => $row['name'] . ' (' . self::pct($row['ratio']) . ')',
                'gas'   => $row['name'] . ' (' . fa_number((float) $row['gas']) . ')',
                default => $row['name'],
            };
        }, $rows);
        return self::join($parts);
    }

    private static function join(array $parts): string
    {
        if (count($parts) < 2) {
            return (string) ($parts[0] ?? '');
        }
        $last = array_pop($parts);
        return implode('، ', $parts) . ' و ' . $last;
    }

    private static function pct(float|int $value): string
    {
        return fa_digits((string) round((float) $value)) . '٪';
    }

    private static function deg(float|int $value): string
    {
        $n = (int) round((float) $value);
        return ($n < 0 ? 'منفی ' : '') . fa_digits((string) abs($n)) . ' درجه';
    }

    private static function src(array $row, string $demoKey): string
    {
        return empty($row[$demoKey]) ? ' (منبع: Open-Meteo)' : ' (برآورد)';
    }
}
