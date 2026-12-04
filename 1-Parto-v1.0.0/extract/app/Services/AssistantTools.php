<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Alert;
use App\Models\NationalPeak;

final class AssistantTools
{
    private ?array $counties = null;
    private ?array $alerts = null;
    private array $forecasts = [];
    private array $called = [];
    private array $ids = [];

    private const CAPITALS = [
        'تبریز' => 'آذربایجان شرقی',
        'ارومیه' => 'آذربایجان غربی',
        'اصفهان' => 'اصفهان',
        'کرج' => 'البرز',
        'بوشهر' => 'بوشهر',
        'شهرکرد' => 'چهارمحال و بختیاری',
        'بیرجند' => 'خراسان جنوبی',
        'مشهد' => 'خراسان رضوی',
        'بجنورد' => 'خراسان شمالی',
        'اهواز' => 'خوزستان',
        'آبادان' => 'خوزستان',
        'زاهدان' => 'سیستان و بلوچستان',
        'چابهار' => 'سیستان و بلوچستان',
        'شیراز' => 'فارس',
        'سنندج' => 'کردستان',
        'یاسوج' => 'کهگیلویه و بویر احمد',
        'گرگان' => 'گلستان',
        'رشت' => 'گیلان',
        'خرم آباد' => 'لرستان',
        'خرمآباد' => 'لرستان',
        'ساری' => 'مازندران',
        'اراک' => 'مرکزی',
        'بندرعباس' => 'هرمزگان',
        'بندر عباس' => 'هرمزگان',
        'کیش' => 'هرمزگان',
    ];

    public function __construct(private ?Snapshot $snap = null)
    {
        $this->snap ??= new Snapshot();
    }

    public static function schema(): array
    {
        $slug = ['type' => 'string', 'description' => 'نام استان به فارسی، مثل تهران یا البرز'];
        return [
            self::fn('status', 'وضعیت همین لحظهٔ برق، گاز، دما، کیفیت هوا و هشدار فعال یک استان', ['slug' => $slug], ['slug']),
            self::fn('forecast', 'پیش‌بینی ۲۴ ساعت آیندهٔ یک استان: بازهٔ سبز (بهترین ساعت مصرف)، ساعت اوج و دمای ساعتی', ['slug' => $slug], ['slug']),
            self::fn('subregions', 'خلاصهٔ شهرستان‌های یک استان با دما، هوا و سطح برق برآوردی', ['slug' => $slug], ['slug']),
            self::fn('national', 'آخرین پیک مصرف شبکهٔ سراسری برق و شمار همراهی امروز مردم', [], []),
            self::fn('scenario', 'برآورد صرفه‌جویی برق یک استان اگر درصدی از خانه‌ها همراهی کنند', [
                'slug'          => $slug,
                'participation' => ['type' => 'integer', 'description' => 'درصد خانه‌های همراه، بین ۱ تا ۱۰۰'],
            ], ['slug', 'participation']),
            self::fn('bill', 'بررسی قبض: درستی رقم کنترلی، نوع قبض و اگر شناسهٔ پرداخت هم باشد مبلغ و دوره. شناسه‌ها در پیام با برچسب‌هایی مثل ID1 جایگزین شده‌اند؛ همان برچسب را بفرست. شناسهٔ پرداخت اختیاری است.', [
                'bill_id' => ['type' => 'string', 'description' => 'برچسب شناسهٔ قبض، مثل ID1'],
                'pay_id'  => ['type' => 'string', 'description' => 'برچسب شناسهٔ پرداخت، مثل ID2؛ اگر کاربر نداده خالی بگذار'],
            ], ['bill_id']),
        ];
    }

    private static function fn(string $name, string $description, array $props, array $required): array
    {
        return ['type' => 'function', 'function' => [
            'name'        => $name,
            'description' => $description,
            'parameters'  => ['type' => 'object', 'properties' => (object) $props, 'required' => $required],
        ]];
    }

    public function call(string $name, array $args): array
    {
        $this->called[] = $name;
        $slug = isset($args['slug']) ? $this->resolveSlug((string) $args['slug']) : null;
        return match ($name) {
            'status'     => $slug ? $this->status($slug) : $this->missing(),
            'forecast'   => $slug ? $this->forecast($slug) : $this->missing(),
            'subregions' => $slug ? $this->subregions($slug) : $this->missing(),
            'national'   => $this->national(),
            'scenario'   => $slug ? $this->scenario($slug, (int) ($args['participation'] ?? 10)) : $this->missing(),
            'bill'       => $this->bill((string) ($args['bill_id'] ?? ''), (string) ($args['pay_id'] ?? '')),
            default      => ['ok' => false, 'error' => 'ابزار ناشناخته'],
        };
    }

    public function setIds(array $ids): void
    {
        $this->ids = $ids;
    }

    public function bill(string $billRef, string $payRef = ''): array
    {
        $resolve = fn (string $ref) => $this->ids[strtoupper(trim($ref))] ?? '';
        $bill = $resolve($billRef);
        if ($bill === '') {
            return ['ok' => false, 'field' => 'bill', 'error' => 'شناسهٔ قبض در پیام پیدا نشد'];
        }
        return BillCheck::check($bill, trim($payRef) !== '' ? $resolve($payRef) : '');
    }

    public function resetCalled(): void
    {
        $this->called = [];
    }

    public function called(): array
    {
        return array_values(array_unique($this->called));
    }

    public function counties(): array
    {
        return $this->counties ??= $this->snap->counties();
    }

    public function county(string $slug): ?array
    {
        foreach ($this->counties() as $c) {
            if ($c['slug'] === $slug) {
                return $c;
            }
        }
        return null;
    }

    public function resolveSlug(string $text): ?string
    {
        $text = trim(str_replace(['ي', 'ك', '‌'], ['ی', 'ک', ' '], $text));
        if ($text === '') {
            return null;
        }
        foreach ($this->counties() as $c) {
            if ($c['slug'] === $text || $c['name'] === $text) {
                return $c['slug'];
            }
        }
        return $this->findInText($text);
    }

    public function findInText(string $text): ?string
    {
        $text = str_replace(['ي', 'ك', '‌'], ['ی', 'ک', ' '], $text);
        $names = [];
        foreach ($this->counties() as $c) {
            $names[$c['slug']] = str_replace('‌', ' ', $c['name']);
        }
        uasort($names, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        foreach ($names as $slug => $name) {
            if ($name !== '' && mb_strpos($text, $name) !== false) {
                return (string) $slug;
            }
        }
        foreach (self::CAPITALS as $city => $province) {
            if (preg_match('/(?<!\p{L})' . preg_quote($city, '/') . '(?!\p{L})/u', $text)) {
                $key = str_replace(' ', '', $province);
                foreach ($names as $slug => $name) {
                    if (str_replace(' ', '', $name) === $key) {
                        return (string) $slug;
                    }
                }
            }
        }
        return null;
    }

    public function status(string $slug): array
    {
        $c = $this->county($slug);
        if ($c === null) {
            return $this->missing();
        }
        $alert = Alert::pickFor($this->alerts(), (int) $c['id']);
        return [
            'ok'          => true,
            'province'    => $c['name'],
            'slug'        => $c['slug'],
            'at'          => jdate('time', time()),
            'electricity' => [
                'level'    => $c['elec_level'],
                'word'     => sky_word($c['elec_level']),
                'ratio'    => (int) round($c['ratio']),
                'source'   => 'برآورد',
                'estimate' => true,
            ],
            'gas'         => [
                'level'    => $c['gas_level'],
                'word'     => level_label($c['gas_level']),
                'index'    => (int) round($c['gas']),
                'source'   => 'برآورد',
                'estimate' => true,
            ],
            'temperature' => $c['temp_demo'] ? null : [
                'c'        => (int) round($c['temp']),
                'source'   => 'Open-Meteo',
                'estimate' => false,
            ],
            'air'         => $c['aqi_demo'] ? null : [
                'us_aqi'   => (int) $c['aqi'],
                'level'    => $c['air_level'],
                'word'     => aqi_word($c['air_level']),
                'source'   => 'Open-Meteo',
                'estimate' => false,
            ],
            'alert'       => $alert === null ? null : [
                'level' => $alert['level'],
                'title' => $alert['title'],
                'body'  => (string) ($alert['body'] ?? ''),
                'where' => $alert['county_name'] ?? 'کل کشور',
            ],
        ];
    }

    public function forecast(string $slug): array
    {
        $data = $this->forecastData($slug);
        if ($data === null || $data['empty']) {
            return ['ok' => false, 'province' => $this->county($slug)['name'] ?? $slug, 'error' => 'پیش‌بینی ساعتی الان در دسترس نیست'];
        }
        $hours = [];
        foreach (array_slice($data['hours'], 0, 24, true) as $i => $h) {
            if ($i % 2 === 0) {
                $hours[] = ['hour' => $h['hour'], 'level' => $h['level'], 'ratio' => $h['ratio'], 'temp' => $h['temp'], 'aqi' => $h['aqi']];
            }
        }
        $temps = array_values(array_filter(array_column($data['hours'], 'temp'), fn ($t) => $t !== null));
        return [
            'ok'        => true,
            'province'  => $data['name'],
            'now_hour'  => (int) $data['hours'][0]['hour'],
            'now_level' => $data['hours'][0]['level'],
            'green'     => $data['green'] === null ? null : [
                'from'  => $data['green']['from'],
                'to'    => $data['green']['to'],
                'level' => $data['green']['level'],
                'text'  => $data['green']['from_text'] . ' تا ' . $data['green']['to_text'],
            ],
            'peak'      => $data['peak'],
            'temp_min'  => $temps ? (int) round(min($temps)) : null,
            'temp_max'  => $temps ? (int) round(max($temps)) : null,
            'hours'     => $hours,
            'sources'   => ['load' => 'برآورد', 'temp' => 'Open-Meteo', 'aqi' => 'Open-Meteo'],
        ];
    }

    public function forecastData(string $slug): ?array
    {
        if (!array_key_exists($slug, $this->forecasts)) {
            try {
                $this->forecasts[$slug] = Forecast::forSlug($slug, $this->snap);
            } catch (\Throwable) {
                $this->forecasts[$slug] = null;
            }
        }
        return $this->forecasts[$slug];
    }

    public function subregions(string $slug): array
    {
        try {
            $data = Subregions::forSlug($slug);
        } catch (\Throwable) {
            $data = null;
        }
        if ($data === null || $data['empty']) {
            return ['ok' => false, 'error' => 'فهرست شهرستان‌ها الان در دسترس نیست'];
        }
        $items = array_map(fn ($i) => [
            'name'       => $i['name'],
            'temp'       => $i['temp'],
            'us_aqi'     => $i['aqi'],
            'air_level'  => $i['air_level'],
            'elec_level' => $i['elec_level'],
        ], array_slice($data['items'], 0, 20));
        return ['ok' => true, 'province' => $data['province']['name'], 'items' => $items, 'electricity_source' => 'برآورد', 'weather_source' => 'Open-Meteo'];
    }

    public function national(): array
    {
        try {
            $peak = NationalPeak::recent(1)[0] ?? null;
        } catch (\Throwable) {
            $peak = null;
        }
        try {
            $live = LiveStats::cached();
            $support = (int) ($live['cards']['support']['today'] ?? 0);
        } catch (\Throwable) {
            $support = null;
        }
        return [
            'ok'            => $peak !== null || $support !== null,
            'peak'          => $peak === null ? null : [
                'day'     => jdate('long', (string) $peak['day']),
                'mw'      => (int) $peak['peak_mw'],
                'time'    => $peak['peak_time'] ? substr((string) $peak['peak_time'], 0, 5) : null,
                'source'  => (string) $peak['source'],
            ],
            'support_today' => $support,
        ];
    }

    public function scenario(string $slug, int $participation): array
    {
        $c = $this->county($slug);
        if ($c === null) {
            return $this->missing();
        }
        $participation = max(1, min(100, $participation));
        try {
            $r = (new Scenario($this->snap))->run([$c], $c['name'], $c['slug'], 0.0, $participation, (int) date('G'));
        } catch (\Throwable) {
            return ['ok' => false, 'error' => 'برآورد ممکن نشد'];
        }
        return [
            'ok'            => true,
            'province'      => $c['name'],
            'participation' => $participation,
            'saving_mw'     => (int) $r['saving'],
            'level_after'   => $r['after']['elec_level'] ?? null,
            'source'        => 'برآورد',
            'estimate'      => true,
        ];
    }

    private function alerts(): array
    {
        if ($this->alerts === null) {
            try {
                $this->alerts = Alert::active();
            } catch (\Throwable) {
                $this->alerts = [];
            }
        }
        return $this->alerts;
    }

    private function missing(): array
    {
        return ['ok' => false, 'error' => 'استان پیدا نشد'];
    }
}
