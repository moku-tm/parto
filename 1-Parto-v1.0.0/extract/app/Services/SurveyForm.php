<?php
declare(strict_types=1);

namespace App\Services;

final class SurveyForm
{
    public const IDEA_MAX = 500;

    public static function questions(): array
    {
        return [
            [
                'name'    => 'outage',
                'type'    => 'choice',
                'title'   => 'این زمستون چقدر قطعی برق یا افت فشار گاز داشتید؟',
                'options' => ['weekly' => 'هفته‌ای چند بار', 'monthly' => 'ماهی چند بار', 'rare' => 'خیلی کم', 'never' => 'اصلاً'],
            ],
            [
                'name'    => 'shift',
                'type'    => 'choice',
                'title'   => 'اگه بدونی ساعت اوج مصرف کِیه، کارهای پرمصرف رو جابه‌جا می‌کنی؟',
                'options' => ['sure' => 'حتماً', 'maybe' => 'احتمالاً', 'unsure' => 'مطمئن نیستم', 'no' => 'نه'],
            ],
            [
                'name'    => 'feature',
                'type'    => 'choice',
                'title'   => 'کدوم بخش پرتو بیشتر به کارت میاد؟',
                'options' => ['forecast' => 'پیش‌بینی ۲۴ ساعت', 'green' => 'ساعت سبز', 'air' => 'کیفیت هوا', 'alerts' => 'هشدار محله', 'support' => 'من همراهم'],
            ],
            [
                'name'   => 'recommend',
                'type'   => 'scale',
                'title'  => 'چقدر احتمال داره پرتو رو به یه دوست یا همسایه معرفی کنی؟',
                'min'    => 1,
                'max'    => 5,
                'labels' => [1 => 'اصلاً', 5 => 'حتماً'],
            ],
            [
                'name'        => 'idea',
                'type'        => 'text',
                'title'       => 'اگه بخوای یه چیز به پرتو اضافه کنیم، چی باشه؟',
                'placeholder' => 'مثلاً هشدار قبل از قطعی، یا مقایسه با همسایه‌ها',
                'optional'    => true,
                'max'         => self::IDEA_MAX,
            ],
        ];
    }

    public static function validate(array $input, array $countySlugs): ?array
    {
        $answers = [];
        foreach (self::questions() as $question) {
            $raw = trim((string) ($input[$question['name']] ?? ''));
            if ($question['type'] === 'choice') {
                if (!array_key_exists($raw, $question['options'])) {
                    return null;
                }
                $answers[$question['name']] = $raw;
            } elseif ($question['type'] === 'scale') {
                $value = (int) en_digits($raw);
                if ($value < $question['min'] || $value > $question['max']) {
                    return null;
                }
                $answers[$question['name']] = $value;
            } else {
                $answers[$question['name']] = mb_substr(strip_tags($raw), 0, $question['max']);
            }
        }
        $county = (string) ($input['county'] ?? '');
        $answers['county'] = in_array($county, $countySlugs, true) ? $county : null;
        return $answers;
    }

    public static function label(string $name, string|int $value): string
    {
        foreach (self::questions() as $question) {
            if ($question['name'] === $name) {
                return (string) ($question['options'][$value] ?? $value);
            }
        }
        return (string) $value;
    }
}
