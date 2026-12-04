<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\County;

final class Forecast
{
    public const HOURS = 24;

    public static function forSlug(string $slug, ?Snapshot $snap = null, ?int $now = null): ?array
    {
        $county = County::findBySlug($slug);
        if ($county === null) {
            return null;
        }
        $snap ??= new Snapshot();
        $now ??= time();
        $sim = $snap->simulator();
        $feed = $snap->hourlyFeed($county['slug']);
        $capacity = $sim->countyCapacity($county);
        $start = (int) strtotime(date('Y-m-d H:00:00', $now));

        $rows = [];
        for ($i = 0; $i < self::HOURS; $i++) {
            $ts = $start + $i * 3600;
            $key = date('Y-m-d\\TH', $ts);
            $temp = isset($feed['temp'][$key]) ? (float) $feed['temp'][$key] : null;
            $code = isset($feed['code'][$key]) ? (int) $feed['code'][$key] : null;
            $aqi = isset($feed['aqi'][$key]) ? (int) $feed['aqi'][$key] : null;
            $load = $temp !== null && $capacity > 0 ? $sim->countyLoad($county, $ts, $temp) : null;
            $hour = (int) date('G', $ts);
            $rows[] = [
                'ts'        => $ts,
                'hour'      => $hour,
                'label'     => $i === 0 ? 'اکنون' : fa_digits((string) $hour),
                'temp'      => $temp !== null ? round($temp, 1) : null,
                'code'      => $code,
                'icon'      => $code !== null ? self::icon($code, $hour) : null,
                'sky'       => $code !== null ? self::word($code) : null,
                'aqi'       => $aqi,
                'aqi_level' => $aqi !== null ? Levels::air($aqi) : null,
                'load'      => $load !== null ? (int) round($load) : null,
                'ratio'     => $load !== null ? (int) round($load / $capacity * 100) : null,
                'level'     => $load !== null ? Levels::electricity($load, $capacity) : null,
            ];
        }

        $filled = array_filter($rows, fn ($r) => $r['temp'] !== null);
        return [
            'ok'       => true,
            'slug'     => $county['slug'],
            'name'     => $county['name_fa'],
            'from'     => ['jalali' => jdate('long', $start), 'miladi' => miladi_date($start), 'hour' => fa_hour((int) date('G', $start))],
            'capacity' => (int) round($capacity),
            'hours'    => $rows,
            'empty'    => $filled === [],
            'green'    => self::green($rows),
            'peak'     => self::peak($rows),
            'sources'  => [
                'temp' => ['name' => 'Open-Meteo', 'at' => $feed['weather_at'] ? jdate('time', (int) $feed['weather_at']) : null, 'estimate' => false],
                'aqi'  => ['name' => 'Open-Meteo', 'at' => $feed['air_at'] ? jdate('time', (int) $feed['air_at']) : null, 'estimate' => false],
                'load' => ['name' => 'برآورد', 'at' => null, 'estimate' => true],
            ],
        ];
    }

    public static function green(array $rows): ?array
    {
        $levels = array_values(array_filter(array_column($rows, 'level')));
        if ($levels === []) {
            return null;
        }
        $min = min(array_map(fn ($l) => Levels::ORDER[$l], $levels));
        $best = null;
        $run = null;
        foreach ($rows as $i => $row) {
            if ($row['level'] !== null && Levels::ORDER[$row['level']] === $min) {
                $run ??= ['start' => $i, 'end' => $i];
                $run['end'] = $i;
                if ($best === null || $run['end'] - $run['start'] > $best['end'] - $best['start']) {
                    $best = $run;
                }
            } else {
                $run = null;
            }
        }
        $best = self::focus($rows, $best);
        $first = $rows[$best['start']];
        $last = $rows[$best['end']];
        return [
            'from'  => $first['hour'],
            'to'    => (int) date('G', $last['ts'] + 3600),
            'hours' => $best['end'] - $best['start'] + 1,
            'level' => array_search($min, Levels::ORDER, true),
            'from_text' => fa_hour($first['hour']),
            'to_text'   => fa_hour((int) date('G', $last['ts'] + 3600)),
        ];
    }

    private static function focus(array $rows, array $run): array
    {
        $size = 4;
        if ($run['end'] - $run['start'] + 1 <= 6) {
            return $run;
        }
        $pick = null;
        foreach ([true, false] as $daytime) {
            for ($i = $run['start']; $i + $size - 1 <= $run['end']; $i++) {
                $sum = 0.0;
                $ok = true;
                for ($j = $i; $j < $i + $size; $j++) {
                    $hour = (int) $rows[$j]['hour'];
                    if ($rows[$j]['load'] === null || ($daytime && ($hour < 7 || $hour > 22))) {
                        $ok = false;
                        break;
                    }
                    $sum += (float) $rows[$j]['load'];
                }
                if ($ok && ($pick === null || $sum < $pick['sum'])) {
                    $pick = ['start' => $i, 'end' => $i + $size - 1, 'sum' => $sum];
                }
            }
            if ($pick !== null) {
                break;
            }
        }
        return $pick === null ? $run : ['start' => $pick['start'], 'end' => $pick['end']];
    }

    public static function peak(array $rows): ?array
    {
        $peak = null;
        foreach ($rows as $row) {
            if ($row['load'] !== null && ($peak === null || $row['load'] > $peak['load'])) {
                $peak = $row;
            }
        }
        return $peak === null ? null : [
            'hour'  => $peak['hour'],
            'ratio' => $peak['ratio'],
            'level' => $peak['level'],
            'text'  => fa_hour($peak['hour']),
        ];
    }

    public static function icon(int $code, int $hour): string
    {
        $night = $hour >= 19 || $hour < 6;
        return match (true) {
            $code <= 1                                   => $night ? 'ti-moon-stars' : 'ti-sun',
            $code <= 3                                   => 'ti-cloud',
            $code === 45 || $code === 48                 => 'ti-cloud-fog',
            $code >= 95                                  => 'ti-cloud-storm',
            ($code >= 71 && $code <= 77) || $code === 85 || $code === 86 => 'ti-cloud-snow',
            ($code >= 51 && $code <= 67) || ($code >= 80 && $code <= 82) => 'ti-cloud-rain',
            default                                      => 'ti-cloud',
        };
    }

    public static function word(int $code): string
    {
        return match (true) {
            $code === 0                                  => 'صاف',
            $code <= 2                                   => 'کمی ابری',
            $code === 3                                  => 'ابری',
            $code === 45 || $code === 48                 => 'مه',
            $code >= 95                                  => 'رعد و برق',
            ($code >= 71 && $code <= 77) || $code === 85 || $code === 86 => 'برف',
            $code >= 51 && $code <= 57                   => 'نم‌نم باران',
            ($code >= 61 && $code <= 67) || ($code >= 80 && $code <= 82) => 'باران',
            default                                      => 'ابری',
        };
    }
}
