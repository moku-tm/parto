<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\ClimateNormal;
use App\Models\County;
use App\Models\Dataset;
use App\Models\LoadModel;
use App\Models\NationalPeak;
use App\Models\WeatherHourly;

final class DatasetImport
{
    public const MAX_BYTES = 8388608;
    public const MAX_ERRORS = 50;
    public const SAMPLE = 20;

    public const LABELS = [
        'peaks'   => 'پیک سراسری',
        'weather' => 'هواشناسی ساعتی',
        'normals' => 'نرمال اقلیمی',
        'model'   => 'مدل خطی بار',
    ];

    public const ICONS = [
        'peaks'   => 'ti-bolt',
        'weather' => 'ti-temperature',
        'normals' => 'ti-chart-bar',
        'model'   => 'chart-line',
    ];

    public const MONTHS = [1 => 'ژانویه', 'فوریه', 'مارس', 'آوریل', 'مه', 'ژوئن', 'ژوئیه', 'اوت', 'سپتامبر', 'اکتبر', 'نوامبر', 'دسامبر'];

    public const FIELDS = [
        'peaks' => [
            'day'           => ['تاریخ', ['date', 'day', 'تاریخ', 'روز']],
            'peak_mw'       => ['پیک شب (مگاوات)', ['peak', 'peak_mw', 'night_peak', 'night_peak_mw', 'peak_night_mw', 'پیک', 'پیک شب']],
            'peak_time'     => ['ساعت پیک شب', ['peak_time', 'night_peak_time', 'ساعت پیک', 'ساعت پیک شب']],
            'day_peak_mw'   => ['پیک روز (مگاوات)', ['day_peak', 'day_peak_mw', 'peak_day_mw', 'پیک روز']],
            'day_peak_time' => ['ساعت پیک روز', ['day_peak_time', 'peak_day_time', 'ساعت پیک روز']],
        ],
        'weather' => [
            'place'    => ['مکان', ['city', 'province', 'location', 'place', 'station', 'region', 'استان', 'شهر', 'شهرستان', 'مکان']],
            'datetime' => ['زمان', ['time', 'datetime', 'date_time', 'timestamp', 'زمان', 'تاریخ و ساعت']],
            'date'     => ['تاریخ', ['date', 'day', 'تاریخ', 'روز']],
            'hour'     => ['ساعت', ['hour', 'ساعت']],
            'temp'     => ['دما (°C)', ['temp', 'temp_c', 'temperature', 'temperature_2m', 't2m', 'دما']],
            'humidity' => ['رطوبت (٪)', ['humidity', 'relative_humidity', 'relative_humidity_2m', 'rh', 'رطوبت']],
            'wind'     => ['باد (km/h)', ['wind', 'wind_kmh', 'wind_speed', 'wind_speed_10m', 'باد', 'سرعت باد']],
        ],
        'normals' => [
            'place'  => ['مکان', ['city', 'province', 'location', 'place', 'station', 'استان', 'شهر', 'شهرستان', 'مکان']],
            'month'  => ['ماه میلادی', ['month', 'ماه', 'ماه میلادی']],
            'hour'   => ['ساعت', ['hour', 'ساعت']],
            'mean'   => ['میانگین دما', ['temp_normal_c', 'temp_normal', 'normal', 'temp_mean', 'mean', 'temp', 'temperature', 'میانگین', 'میانگین دما', 'دما', 'نرمال']],
            'min'    => ['کمینه', ['temp_min', 'min', 'کمینه']],
            'max'    => ['بیشینه', ['temp_max', 'max', 'بیشینه']],
            'period' => ['دوره', ['period', 'دوره']],
        ],
        'model' => [
            'scope'     => ['دامنه', ['scope', 'دامنه']],
            'intercept' => ['عرض از مبدأ', ['intercept', 'عرض از مبدأ', 'عرض از مبدا']],
            'coef_temp' => ['ضریب دما', ['coef_temp', 'temp', 'ضریب دما']],
            'coef_cdd'  => ['ضریب CDD', ['coef_cdd', 'cdd', 'ضریب cdd']],
            'coef_hdd'  => ['ضریب HDD', ['coef_hdd', 'hdd', 'ضریب hdd']],
            'r2'        => ['R²', ['r2', 'r²', 'r_squared', 'rsquared']],
            'n_obs'     => ['تعداد مشاهده', ['n', 'n_obs', 'observations', 'تعداد مشاهده']],
            'fit_from'  => ['از تاریخ', ['fit_from', 'from', 'trained_from', 'از تاریخ']],
            'fit_to'    => ['تا تاریخ', ['fit_to', 'to', 'trained_to', 'تا تاریخ']],
        ],
    ];

    public const ORDER = [
        'peaks'   => ['day', 'peak_mw', 'peak_time', 'day_peak_mw', 'day_peak_time'],
        'weather' => ['place', 'date', 'hour', 'temp', 'humidity', 'wind'],
        'normals' => ['place', 'month', 'mean', 'min', 'max', 'period'],
        'model'   => ['scope', 'intercept', 'coef_temp', 'coef_cdd', 'coef_hdd', 'r2', 'n_obs', 'fit_from', 'fit_to'],
    ];

    public const REQUIRED = [
        'peaks'   => ['day', 'peak_mw'],
        'weather' => ['place', 'temp'],
        'normals' => ['place', 'month', 'mean'],
        'model'   => ['scope', 'fit_from', 'fit_to'],
    ];

    public const DISPLAY = [
        'peaks'   => ['تاریخ', 'پیک شب (مگاوات)', 'ساعت پیک شب', 'پیک روز (مگاوات)', 'ساعت پیک روز'],
        'weather' => ['استان', 'شهر', 'تاریخ', 'ساعت', 'دما (°C)', 'رطوبت (٪)', 'باد (km/h)'],
        'normals' => ['استان', 'شهر', 'ماه', 'ساعت', 'میانگین دما', 'کمینه', 'بیشینه', 'دوره'],
        'model'   => ['دامنه', 'ضرایب', 'R²', 'MAPE', 'دمای پایه', 'از تاریخ', 'تا تاریخ'],
    ];

    private const LATIN = [
        'tehran'      => ['تهران', 'تهران'],
        'karaj'       => ['البرز', 'کرج'],
        'alborz'      => ['البرز', ''],
        'tabriz'      => ['آذربایجان شرقی', 'تبریز'],
        'urmia'       => ['آذربایجان غربی', 'ارومیه'],
        'orumiyeh'    => ['آذربایجان غربی', 'ارومیه'],
        'ardabil'     => ['اردبیل', 'اردبیل'],
        'isfahan'     => ['اصفهان', 'اصفهان'],
        'esfahan'     => ['اصفهان', 'اصفهان'],
        'ilam'        => ['ایلام', 'ایلام'],
        'bushehr'     => ['بوشهر', 'بوشهر'],
        'shahrekord'  => ['چهارمحال و بختیاری', 'شهرکرد'],
        'birjand'     => ['خراسان جنوبی', 'بیرجند'],
        'mashhad'     => ['خراسان رضوی', 'مشهد'],
        'bojnurd'     => ['خراسان شمالی', 'بجنورد'],
        'bojnourd'    => ['خراسان شمالی', 'بجنورد'],
        'ahvaz'       => ['خوزستان', 'اهواز'],
        'ahwaz'       => ['خوزستان', 'اهواز'],
        'zanjan'      => ['زنجان', 'زنجان'],
        'semnan'      => ['سمنان', 'سمنان'],
        'zahedan'     => ['سیستان و بلوچستان', 'زاهدان'],
        'shiraz'      => ['فارس', 'شیراز'],
        'qazvin'      => ['قزوین', 'قزوین'],
        'qom'         => ['قم', 'قم'],
        'sanandaj'    => ['کردستان', 'سنندج'],
        'kerman'      => ['کرمان', 'کرمان'],
        'kermanshah'  => ['کرمانشاه', 'کرمانشاه'],
        'yasuj'       => ['کهگیلویه و بویراحمد', 'یاسوج'],
        'yasouj'      => ['کهگیلویه و بویراحمد', 'یاسوج'],
        'gorgan'      => ['گلستان', 'گرگان'],
        'rasht'       => ['گیلان', 'رشت'],
        'khorramabad' => ['لرستان', 'خرم‌آباد'],
        'sari'        => ['مازندران', 'ساری'],
        'arak'        => ['مرکزی', 'اراک'],
        'bandarabbas' => ['هرمزگان', 'بندرعباس'],
        'hamadan'     => ['همدان', 'همدان'],
        'yazd'        => ['یزد', 'یزد'],
    ];

    private static ?array $places = null;

    public static function isKind(string $kind): bool
    {
        return isset(self::LABELS[$kind]);
    }

    public static function scan(string $kind, string $path, array $opts = [], ?callable $each = null): array
    {
        $out = ['columns' => [], 'sample' => [], 'errors' => [], 'error_count' => 0, 'total' => 0, 'valid' => 0, 'duplicates' => 0, 'fatal' => null, 'header' => false];
        if (($opts['format'] ?? 'csv') === 'json') {
            return self::scanJson($path, $out, $each);
        }
        $handle = @fopen($path, 'r');
        if ($handle === false) {
            $out['fatal'] = 'فایل خوانده نشد';
            return $out;
        }
        $first = (string) fgets($handle);
        $delimiter = self::delimiter($first);
        rewind($handle);
        $map = null;
        $seen = [];
        $line = 0;
        while (($cells = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $line++;
            if ($line === 1 && isset($cells[0])) {
                $cells[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $cells[0]) ?? '';
            }
            $cells = array_map(fn ($c) => trim(en_digits((string) $c)), $cells);
            if (implode('', $cells) === '') {
                continue;
            }
            if ($map === null) {
                $map = self::headerMap($kind, $cells);
                if ($map !== null) {
                    $out['header'] = true;
                    $out['columns'] = self::describe($kind, $cells, $map);
                    $missing = array_diff(self::REQUIRED[$kind], array_values($map));
                    if ($kind === 'weather' && !in_array('datetime', $map, true) && !in_array('date', $map, true)) {
                        $missing[] = 'datetime';
                    }
                    if ($missing !== []) {
                        $names = array_map(fn ($f) => self::FIELDS[$kind][$f][0] ?? $f, $missing);
                        $out['fatal'] = 'ستون لازم پیدا نشد: ' . implode('، ', $names);
                        fclose($handle);
                        return $out;
                    }
                    continue;
                }
                $map = self::positional($kind, count($cells));
                $out['columns'] = self::describe($kind, array_fill(0, count($cells), ''), $map);
                [$probe] = self::row($kind, self::assoc($cells, $map), $opts);
                if ($probe === null && !self::looksNumeric($cells)) {
                    continue;
                }
            }
            [$row, $error] = self::row($kind, self::assoc($cells, $map), $opts);
            $out['total']++;
            if ($row === null) {
                $out['error_count']++;
                if (count($out['errors']) < self::MAX_ERRORS) {
                    $out['errors'][] = [$line, (string) $error];
                }
                continue;
            }
            $key = self::key($kind, $row);
            if (isset($seen[$key])) {
                $out['duplicates']++;
                continue;
            }
            $seen[$key] = true;
            $out['valid']++;
            $row['_line'] = $line;
            if (count($out['sample']) < self::SAMPLE) {
                $out['sample'][] = $row;
            }
            if ($each !== null) {
                $each($row);
            }
        }
        fclose($handle);
        return $out;
    }

    public static function preview(string $kind, string $path, array $opts): array
    {
        $buffer = [];
        $existing = 0;
        $flush = function () use (&$buffer, &$existing, $kind) {
            if ($buffer !== []) {
                $existing += self::existing($kind, $buffer);
                $buffer = [];
            }
        };
        $scan = self::scan($kind, $path, $opts, function (array $row) use (&$buffer, $flush) {
            $buffer[] = $row;
            if (count($buffer) >= 300) {
                $flush();
            }
        });
        $flush();
        $scan['existing'] = $existing;
        $scan['fresh'] = max(0, $scan['valid'] - $existing);
        return $scan;
    }

    public static function existing(string $kind, array $rows): int
    {
        $found = 0;
        foreach (array_chunk($rows, 300) as $chunk) {
            [$sql, $params] = match ($kind) {
                'peaks' => [
                    'SELECT COUNT(*) FROM national_peaks WHERE day IN (' . self::marks(count($chunk), 1) . ')',
                    array_column($chunk, 'day'),
                ],
                'weather' => [
                    'SELECT COUNT(*) FROM weather_hourly WHERE (province_id, city, ts) IN (' . self::marks(count($chunk), 3) . ')',
                    self::flat($chunk, ['province_id', 'city', 'ts']),
                ],
                'normals' => [
                    'SELECT COUNT(*) FROM climate_normals WHERE (province_id, city, month, hour_key) IN (' . self::marks(count($chunk), 4) . ')',
                    self::flat(array_map(fn ($r) => $r + ['hour_key' => $r['hour'] ?? 24], $chunk), ['province_id', 'city', 'month', 'hour_key']),
                ],
                'model' => [
                    'SELECT COUNT(*) FROM load_models WHERE (scope, fit_from, fit_to) IN (' . self::marks(count($chunk), 3) . ')',
                    self::flat($chunk, ['scope', 'fit_from', 'fit_to']),
                ],
            };
            $found += (int) Database::query($sql, $params)->fetchColumn();
        }
        return $found;
    }

    public static function commit(string $kind, string $path, array $opts, array $meta): array
    {
        $counts = Database::transaction(function () use ($kind, $path, $opts, $meta) {
            $source = mb_substr((string) $meta['source'], 0, 190);
            $id = (int) Dataset::insert([
                'kind'         => $kind,
                'file_name'    => mb_substr((string) $meta['file_name'], 0, 190),
                'source'       => $source,
                'fetched_at'   => $meta['fetched_at'],
                'rows_added'   => 0,
                'rows_updated' => 0,
                'rows_skipped' => 0,
                'meta'         => null,
                'user_id'      => $meta['user_id'] ?? null,
            ]);
            $c = ['added' => 0, 'updated' => 0, 'same' => 0];
            $scan = self::scan($kind, $path, $opts, function (array $row) use ($kind, $id, $source, &$c) {
                $n = match ($kind) {
                    'peaks'   => NationalPeak::upsert($row + ['source' => $source], $id),
                    'weather' => WeatherHourly::upsert($row, $id),
                    'normals' => ClimateNormal::upsert($row, $id),
                    'model'   => LoadModel::upsert($row, $id),
                };
                if ($n === 1) {
                    $c['added']++;
                } elseif ($n >= 2) {
                    $c['updated']++;
                } else {
                    $c['same']++;
                }
            });
            if ($scan['fatal'] !== null) {
                throw new \RuntimeException($scan['fatal']);
            }
            $skipped = $c['same'] + $scan['error_count'] + $scan['duplicates'];
            Dataset::update($id, [
                'rows_added'   => $c['added'],
                'rows_updated' => $c['updated'],
                'rows_skipped' => $skipped,
                'meta'         => json_encode([
                    'total'      => $scan['total'],
                    'invalid'    => $scan['error_count'],
                    'duplicates' => $scan['duplicates'],
                    'unchanged'  => $c['same'],
                    'timezone'   => $opts['tz'] ?? 'tehran',
                    'columns'    => $scan['columns'],
                ], JSON_UNESCAPED_UNICODE),
            ]);
            return ['id' => $id, 'added' => $c['added'], 'updated' => $c['updated'], 'same' => $c['same'], 'skipped' => $skipped];
        });
        if ($kind === 'peaks') {
            Feed::forget('igmc-grid');
        }
        return $counts;
    }

    public static function fetchedAt(string $value): ?string
    {
        $day = self::date(trim(en_digits($value)));
        return $day === null || $day > date('Y-m-d') ? null : $day;
    }

    public static function provinceName(int $id): string
    {
        foreach (County::allCached() as $c) {
            if ((int) $c['id'] === $id) {
                return (string) $c['name_fa'];
            }
        }
        return '';
    }

    public static function scopeName(string $scope): string
    {
        return $scope === 'national' ? 'کل کشور' : (string) (County::findBySlug($scope)['name_fa'] ?? $scope);
    }

    public static function num(mixed $v, int $d = 1): string
    {
        if ($v === null || $v === '') {
            return '—';
        }
        $f = (float) $v;
        $d = abs($f - round($f)) < 1e-9 ? 0 : $d;
        return fa_number($f, $d);
    }

    public static function display(string $kind, array $r): array
    {
        $day = fn ($v) => $v ? jdate('short', $v) : '—';
        $clock = fn ($v) => $v ? fa_digits(substr((string) $v, 0, 5)) : '—';
        return match ($kind) {
            'peaks' => [
                $day($r['day']),
                fa_number((int) $r['peak_mw']),
                $clock($r['peak_time'] ?? null),
                ($r['day_peak_mw'] ?? null) ? fa_number((int) $r['day_peak_mw']) : '—',
                $clock($r['day_peak_time'] ?? null),
            ],
            'weather' => [
                self::provinceName((int) $r['province_id']),
                ($r['city'] ?? '') !== '' ? $r['city'] : '—',
                $day($r['ts']),
                $clock(substr((string) $r['ts'], 11)),
                self::num($r['temp_c']),
                self::num($r['humidity'] ?? null, 0),
                self::num($r['wind_kmh'] ?? null),
            ],
            'normals' => [
                self::provinceName((int) $r['province_id']),
                ($r['city'] ?? '') !== '' ? $r['city'] : '—',
                self::MONTHS[(int) $r['month']] ?? fa_digits((int) $r['month']),
                ($r['hour'] ?? null) === null ? 'ماهانه' : fa_digits(sprintf('%02d:00', (int) $r['hour'])),
                self::num($r['temp_mean']),
                self::num($r['temp_min'] ?? null),
                self::num($r['temp_max'] ?? null),
                ($r['period'] ?? '') !== '' ? fa_digits($r['period']) : '—',
            ],
            'model' => [
                self::scopeName((string) $r['scope']),
                self::coefText($r),
                self::num(self::metric($r, 'r2'), 3),
                ($m = self::metric($r, 'mape')) === null ? '—' : self::num($m, 2) . '٪',
                ($r['base_temp'] ?? null) === null ? '—' : self::num($r['base_temp']) . '°',
                $day($r['fit_from']),
                $day($r['fit_to']),
            ],
        };
    }

    public static function coefficients(array $r): array
    {
        $c = $r['coefficients'] ?? null;
        $c = is_string($c) ? json_decode($c, true) : $c;
        if (!is_array($c)) {
            $c = [];
            foreach (['intercept' => 'intercept', 'temp' => 'coef_temp', 'cdd' => 'coef_cdd', 'hdd' => 'coef_hdd'] as $k => $col) {
                if (isset($r[$col]) && $r[$col] !== null && $r[$col] !== '') {
                    $c[$k] = (float) $r[$col];
                }
            }
        }
        return array_filter($c, fn ($v) => is_int($v) || is_float($v));
    }

    public static function metrics(array $r): array
    {
        $m = $r['metrics'] ?? null;
        $m = is_string($m) ? json_decode($m, true) : $m;
        $m = is_array($m) ? $m : [];
        if (!isset($m['r2']) && isset($r['r2']) && $r['r2'] !== null) {
            $m['r2'] = (float) $r['r2'];
        }
        return array_filter($m, fn ($v) => is_int($v) || is_float($v));
    }

    private static function metric(array $r, string $k): ?float
    {
        $m = self::metrics($r);
        return isset($m[$k]) ? (float) $m[$k] : null;
    }

    private static function coefText(array $r): string
    {
        $parts = [];
        foreach (self::coefficients($r) as $k => $v) {
            $parts[] = $k . ' ' . self::num($v, 3);
        }
        return $parts === [] ? '—' : implode('، ', $parts);
    }

    private static function scanJson(string $path, array $out, ?callable $each): array
    {
        $raw = @file_get_contents($path);
        $data = $raw === false ? null : json_decode((string) preg_replace('/^\xEF\xBB\xBF/', '', $raw), true);
        $out['columns'] = [['JSON', 'مدل']];
        $out['header'] = true;
        if (!is_array($data)) {
            $out['fatal'] = 'فایل JSON خوانا نیست';
            return $out;
        }
        $out['total'] = 1;
        $coef = [];
        foreach ((array) ($data['coefficients'] ?? []) as $k => $v) {
            if (is_numeric($v) && preg_match('/^[A-Za-z0-9_]{1,40}$/', (string) $k)) {
                $coef[(string) $k] = (float) $v;
            }
        }
        $metrics = [];
        foreach (['mae', 'mape', 'r2', 'n_train', 'n_test'] as $k) {
            if (isset($data['metrics'][$k]) && is_numeric($data['metrics'][$k])) {
                $metrics[$k] = in_array($k, ['n_train', 'n_test'], true) ? (int) $data['metrics'][$k] : (float) $data['metrics'][$k];
            }
        }
        $scope = self::scope((string) ($data['scope'] ?? 'national'));
        $from = self::date((string) ($data['trained_from'] ?? ''));
        $to = self::date((string) ($data['trained_to'] ?? ''));
        $base = isset($data['base_temp_c']) && is_numeric($data['base_temp_c']) ? (float) $data['base_temp_c'] : null;
        $error = match (true) {
            $coef === [] || !isset($coef['intercept']) => 'ضریب intercept در coefficients نیست',
            $scope === null => 'scope باید national یا نام یک استان باشد',
            $from === null || $to === null || $from > $to => 'trained_from و trained_to نامعتبرند',
            (isset($coef['cdd']) || isset($coef['hdd'])) && $base === null => 'برای cdd و hdd مقدار base_temp_c لازم است',
            isset($metrics['r2']) && ($metrics['r2'] < -1 || $metrics['r2'] > 1) => 'r2 خارج از بازه است',
            default => null,
        };
        if ($error !== null) {
            $out['error_count'] = 1;
            $out['errors'][] = [1, $error];
            return $out;
        }
        $row = [
            'scope'        => $scope,
            'intercept'    => $coef['intercept'],
            'coef_temp'    => $coef['temp'] ?? null,
            'coef_cdd'     => $coef['cdd'] ?? null,
            'coef_hdd'     => $coef['hdd'] ?? null,
            'r2'           => isset($metrics['r2']) ? round($metrics['r2'], 4) : null,
            'n_obs'        => isset($metrics['n_train']) ? (int) $metrics['n_train'] + (int) ($metrics['n_test'] ?? 0) : null,
            'fit_from'     => $from,
            'fit_to'       => $to,
            'coefficients' => $coef,
            'metrics'      => $metrics,
            'base_temp'    => $base,
            '_line'        => 1,
        ];
        $out['valid'] = 1;
        $out['sample'][] = $row;
        if ($each !== null) {
            $each($row);
        }
        return $out;
    }

    private static function headerMap(string $kind, array $cells): ?array
    {
        $lookup = [];
        foreach (self::FIELDS[$kind] as $field => [, $aliases]) {
            foreach ($aliases as $alias) {
                $lookup[self::norm($alias)] ??= $field;
            }
        }
        $map = [];
        $hits = 0;
        foreach ($cells as $i => $cell) {
            $field = $lookup[self::norm($cell)] ?? null;
            if ($field !== null && !in_array($field, $map, true)) {
                $map[$i] = $field;
                $hits++;
            }
        }
        if ($hits === 0) {
            return null;
        }
        if ($kind === 'weather' && in_array('datetime', $map, true) && in_array('date', $map, true) && !in_array('hour', $map, true)) {
            $i = array_search('datetime', $map, true);
            $map[$i] = 'hour';
        }
        return $map;
    }

    private static function positional(string $kind, int $count): array
    {
        $map = [];
        foreach (self::ORDER[$kind] as $i => $field) {
            if ($i < $count) {
                $map[$i] = $field;
            }
        }
        return $map;
    }

    private static function describe(string $kind, array $cells, array $map): array
    {
        $cols = [];
        foreach ($cells as $i => $cell) {
            $name = $cell !== '' ? $cell : 'ستون ' . fa_digits($i + 1);
            $cols[] = [$name, isset($map[$i]) ? self::FIELDS[$kind][$map[$i]][0] : null];
        }
        return $cols;
    }

    private static function assoc(array $cells, array $map): array
    {
        $v = [];
        foreach ($map as $i => $field) {
            $v[$field] = (string) ($cells[$i] ?? '');
        }
        return $v;
    }

    private static function row(string $kind, array $v, array $opts): array
    {
        foreach (self::REQUIRED[$kind] as $field) {
            if (($v[$field] ?? '') === '') {
                return [null, 'مقدار «' . self::FIELDS[$kind][$field][0] . '» خالی است'];
            }
        }
        return match ($kind) {
            'peaks'   => self::peakRow($v),
            'weather' => self::weatherRow($v, $opts),
            'normals' => self::normalRow($v),
            'model'   => self::modelRow($v),
        };
    }

    private static function peakRow(array $v): array
    {
        $day = self::date($v['day']);
        if ($day === null) {
            return [null, 'تاریخ نامعتبر'];
        }
        $peak = self::int($v['peak_mw']);
        if ($peak === null || $peak < 10000 || $peak > 100000) {
            return [null, 'پیک شب باید بین ۱۰٬۰۰۰ و ۱۰۰٬۰۰۰ مگاوات باشد'];
        }
        $dayPeak = self::int($v['day_peak_mw'] ?? '');
        if ($dayPeak !== null && ($dayPeak < 5000 || $dayPeak > 100000)) {
            return [null, 'پیک روز خارج از بازهٔ ۵٬۰۰۰ تا ۱۰۰٬۰۰۰ مگاوات است'];
        }
        foreach (['peak_time' => 'ساعت پیک شب', 'day_peak_time' => 'ساعت پیک روز'] as $f => $label) {
            if (($v[$f] ?? '') !== '' && self::time($v[$f]) === null) {
                return [null, $label . ' نامعتبر'];
            }
        }
        return [[
            'day'           => $day,
            'peak_mw'       => $peak,
            'peak_time'     => self::time($v['peak_time'] ?? ''),
            'day_peak_mw'   => $dayPeak,
            'day_peak_time' => self::time($v['day_peak_time'] ?? ''),
        ], null];
    }

    private static function weatherRow(array $v, array $opts): array
    {
        $place = self::place($v['place']);
        if ($place === null) {
            return [null, 'مکان «' . mb_substr($v['place'], 0, 40) . '» پیدا نشد'];
        }
        $ts = null;
        if (($v['datetime'] ?? '') !== '') {
            $ts = self::datetime($v['datetime']);
        }
        if ($ts === null && ($v['date'] ?? '') !== '') {
            $day = self::date($v['date']);
            $hour = self::hour($v['hour'] ?? '');
            if ($day !== null && $hour !== null) {
                $ts = sprintf('%s %02d:00:00', $day, $hour);
            }
        }
        if ($ts === null) {
            return [null, 'زمان نامعتبر؛ مثل 2026-09-01 13:00 یا تاریخ و ساعت جدا'];
        }
        if (($opts['tz'] ?? 'tehran') === 'utc') {
            $ts = (new \DateTimeImmutable($ts, new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('Asia/Tehran'))->format('Y-m-d H:i:s');
        }
        $temp = self::float($v['temp']);
        if ($temp === null || $temp < -40 || $temp > 60) {
            return [null, 'دما باید بین منفی ۴۰ و ۶۰ درجه باشد'];
        }
        $humidity = self::float($v['humidity'] ?? '');
        if ($humidity !== null && ($humidity < 0 || $humidity > 100)) {
            return [null, 'رطوبت باید بین ۰ و ۱۰۰ باشد'];
        }
        $wind = self::float($v['wind'] ?? '');
        if ($wind !== null && ($wind < 0 || $wind > 250)) {
            return [null, 'سرعت باد خارج از بازه است'];
        }
        return [[
            'province_id' => $place[0],
            'city'        => $place[1],
            'ts'          => $ts,
            'temp_c'      => round($temp, 1),
            'humidity'    => $humidity === null ? null : (int) round($humidity),
            'wind_kmh'    => $wind === null ? null : round($wind, 1),
        ], null];
    }

    private static function normalRow(array $v): array
    {
        $place = self::place($v['place']);
        if ($place === null) {
            return [null, 'مکان «' . mb_substr($v['place'], 0, 40) . '» پیدا نشد'];
        }
        $month = self::month($v['month']);
        if ($month === null) {
            return [null, 'ماه باید عدد ۱ تا ۱۲ باشد'];
        }
        $hour = null;
        if (($v['hour'] ?? '') !== '') {
            $hour = self::hour($v['hour']);
            if ($hour === null) {
                return [null, 'ساعت باید عدد ۰ تا ۲۳ باشد'];
            }
        }
        $mean = self::float($v['mean']);
        if ($mean === null || $mean < -40 || $mean > 55) {
            return [null, 'میانگین دما نامعتبر'];
        }
        $min = self::float($v['min'] ?? '');
        $max = self::float($v['max'] ?? '');
        if (($min !== null && $min > $mean) || ($max !== null && $max < $mean)) {
            return [null, 'کمینه و بیشینه با میانگین نمی‌خواند'];
        }
        $period = (string) ($v['period'] ?? '');
        if ($period !== '' && !preg_match('/^\d{4}\s*[-–]\s*\d{4}$/u', $period)) {
            return [null, 'دوره باید مثل ۱۹۹۱-۲۰۲۰ باشد'];
        }
        return [[
            'province_id' => $place[0],
            'city'        => $place[1],
            'month'       => $month,
            'hour'        => $hour,
            'temp_mean'   => round($mean, 1),
            'temp_min'    => $min === null ? null : round($min, 1),
            'temp_max'    => $max === null ? null : round($max, 1),
            'period'      => (string) preg_replace('/\s*[-–]\s*/u', '-', $period),
        ], null];
    }

    private static function modelRow(array $v): array
    {
        $scope = self::scope($v['scope']);
        if ($scope === null) {
            return [null, 'دامنه باید national یا نام یک استان باشد'];
        }
        $intercept = self::float($v['intercept'] ?? '');
        if ($intercept === null) {
            return [null, 'عرض از مبدأ لازم است'];
        }
        $r2 = self::float($v['r2'] ?? '');
        if ($r2 !== null && ($r2 < -1 || $r2 > 1)) {
            return [null, 'R² خارج از بازه است'];
        }
        $n = self::int($v['n_obs'] ?? '');
        if ($n !== null && $n < 1) {
            return [null, 'تعداد مشاهده نامعتبر'];
        }
        $from = self::date($v['fit_from']);
        $to = self::date($v['fit_to']);
        if ($from === null || $to === null || $from > $to) {
            return [null, 'بازهٔ برازش نامعتبر'];
        }
        $coef = array_filter([
            'intercept' => $intercept,
            'temp'      => self::float($v['coef_temp'] ?? ''),
            'cdd'       => self::float($v['coef_cdd'] ?? ''),
            'hdd'       => self::float($v['coef_hdd'] ?? ''),
        ], fn ($x) => $x !== null);
        return [[
            'scope'        => $scope,
            'intercept'    => $intercept,
            'coef_temp'    => $coef['temp'] ?? null,
            'coef_cdd'     => $coef['cdd'] ?? null,
            'coef_hdd'     => $coef['hdd'] ?? null,
            'r2'           => $r2 === null ? null : round($r2, 4),
            'n_obs'        => $n,
            'fit_from'     => $from,
            'fit_to'       => $to,
            'coefficients' => $coef,
            'metrics'      => $r2 === null ? [] : ['r2' => $r2],
            'base_temp'    => null,
        ], null];
    }

    private static function key(string $kind, array $row): string
    {
        return match ($kind) {
            'peaks'   => $row['day'],
            'weather' => $row['province_id'] . '|' . $row['city'] . '|' . $row['ts'],
            'normals' => $row['province_id'] . '|' . $row['city'] . '|' . $row['month'] . '|' . ($row['hour'] ?? 'm'),
            'model'   => $row['scope'] . '|' . $row['fit_from'] . '|' . $row['fit_to'],
        };
    }

    private static function delimiter(string $line): string
    {
        $counts = [',' => substr_count($line, ','), ';' => substr_count($line, ';'), "\t" => substr_count($line, "\t")];
        arsort($counts);
        $best = (string) array_key_first($counts);
        return $counts[$best] > 0 ? $best : ',';
    }

    private static function looksNumeric(array $cells): bool
    {
        $numeric = 0;
        foreach ($cells as $cell) {
            if (preg_match('/^[-+]?[\d.,:\/\sT-]+$/', $cell)) {
                $numeric++;
            }
        }
        return $numeric * 2 >= count($cells);
    }

    private static function norm(string $s): string
    {
        $s = mb_strtolower(trim(en_digits($s)));
        $s = (string) preg_replace('/\([^)]*\)|\[[^\]]*\]/u', '', $s);
        $s = str_replace(['ي', 'ك', 'أ', 'إ'], ['ی', 'ک', 'ا', 'ا'], $s);
        return (string) preg_replace('/[\s_\-.\x{200C}\x{0640}]+/u', '', $s);
    }

    private static function date(string $value): ?string
    {
        $value = trim($value);
        return parse_jalali_date($value) ?? self::isoDate($value);
    }

    private static function isoDate(string $value): ?string
    {
        if (!preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})$/', trim($value), $m) || (int) $m[1] < 1900 || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }
        return sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
    }

    private static function datetime(string $value): ?string
    {
        if (!preg_match('/^(\S+?)(?:[T\s]+)(\d{1,2})(?::(\d{2}))?(?::\d{2})?(?:\.\d+)?(Z|[+-]00:?00)?$/', trim($value), $m)) {
            return null;
        }
        $day = self::date($m[1]);
        $hour = (int) $m[2];
        $min = (int) ($m[3] ?? 0);
        if ($day === null || $hour > 23 || $min > 59) {
            return null;
        }
        return sprintf('%s %02d:00:00', $day, $hour);
    }

    private static function hour(string $value): ?int
    {
        return preg_match('/^(\d{1,2})(?::00(?::00)?)?$/', trim($value), $m) && (int) $m[1] <= 23 ? (int) $m[1] : null;
    }

    private static function month(string $value): ?int
    {
        $value = mb_strtolower(trim($value));
        if (preg_match('/^\d{1,2}$/', $value)) {
            $n = (int) $value;
            return $n >= 1 && $n <= 12 ? $n : null;
        }
        $names = ['jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'may' => 5, 'jun' => 6, 'jul' => 7, 'aug' => 8, 'sep' => 9, 'oct' => 10, 'nov' => 11, 'dec' => 12];
        $key = substr($value, 0, 3);
        if (isset($names[$key])) {
            return $names[$key];
        }
        $fa = array_search(str_replace(' ', '', $value), array_map(fn ($m) => str_replace(' ', '', $m), self::MONTHS), true);
        return $fa === false ? null : (int) $fa;
    }

    private static function time(string $value): ?string
    {
        return preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', trim($value), $m) ? sprintf('%02d:%02d:00', $m[1], $m[2]) : null;
    }

    private static function int(string $value): ?int
    {
        $value = str_replace([',', '٬', ' ', "\u{200C}"], '', trim($value));
        return preg_match('/^-?\d+$/', $value) ? (int) $value : null;
    }

    private static function float(string $value): ?float
    {
        $value = str_replace(['٫', '−'], ['.', '-'], str_replace(['٬', ' '], '', trim($value)));
        if (preg_match('/^-?\d+,\d+$/', $value)) {
            $value = str_replace(',', '.', $value);
        }
        $value = str_replace(',', '', $value);
        return is_numeric($value) ? (float) $value : null;
    }

    private static function places(): array
    {
        if (self::$places !== null) {
            return self::$places;
        }
        $byName = [];
        $places = [];
        foreach (County::allCached() as $c) {
            $id = (int) $c['id'];
            $byName[self::norm((string) $c['name_fa'])] = $id;
            $places[self::norm((string) $c['slug'])] ??= [$id, ''];
            $places[self::norm((string) $c['name_fa'])] ??= [$id, ''];
        }
        $findProvince = function (string $fa) use ($byName): ?int {
            $n = self::norm($fa);
            if (isset($byName[$n])) {
                return $byName[$n];
            }
            foreach ($byName as $name => $id) {
                if (str_contains($name, $n) || str_contains($n, $name)) {
                    return $id;
                }
            }
            return null;
        };
        try {
            $subs = Database::query('SELECT province_id, slug, name_fa FROM subregions')->fetchAll();
        } catch (\Throwable) {
            $subs = [];
        }
        foreach ($subs as $s) {
            $entry = [(int) $s['province_id'], (string) $s['name_fa']];
            $places[self::norm((string) $s['name_fa'])] ??= $entry;
            $places[self::norm((string) $s['slug'])] ??= $entry;
        }
        foreach (self::LATIN as $latin => [$provinceFa, $cityFa]) {
            $pid = $findProvince($provinceFa);
            if ($pid === null) {
                continue;
            }
            $places[self::norm($latin)] = [$pid, $cityFa];
            if ($cityFa !== '') {
                $places[self::norm($cityFa)] = [$pid, $cityFa];
            }
        }
        return self::$places = $places;
    }

    private static function place(string $value): ?array
    {
        return self::places()[self::norm($value)] ?? null;
    }

    private static function scope(string $value): ?string
    {
        $v = self::norm($value);
        if (in_array($v, ['national', 'iran', 'کشور', 'کلکشور', 'سراسری', 'all'], true)) {
            return 'national';
        }
        $place = self::places()[$v] ?? null;
        if ($place === null) {
            return null;
        }
        foreach (County::allCached() as $c) {
            if ((int) $c['id'] === $place[0]) {
                return (string) $c['slug'];
            }
        }
        return null;
    }

    private static function marks(int $rows, int $cols): string
    {
        $one = $cols === 1 ? '?' : '(' . implode(', ', array_fill(0, $cols, '?')) . ')';
        return implode(', ', array_fill(0, $rows, $one));
    }

    private static function flat(array $rows, array $cols): array
    {
        $out = [];
        foreach ($rows as $row) {
            foreach ($cols as $col) {
                $out[] = $row[$col];
            }
        }
        return $out;
    }
}
