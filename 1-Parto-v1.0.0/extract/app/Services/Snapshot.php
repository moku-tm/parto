<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Cache\Fresh;
use App\Models\County;
use App\Services\Sources\IgmcGrid;
use App\Services\Sources\OpenMeteoAir;
use App\Services\Sources\OpenMeteoWeather;
use App\Services\Sources\Source;

final class Snapshot
{
    private GridSimulator $sim;
    private Fresh $weather;
    private Fresh $air;
    private Fresh $grid;

    public function __construct(?GridSimulator $sim = null)
    {
        $this->weather = $this->safeFeed(new OpenMeteoWeather());
        $this->air = $this->safeFeed(new OpenMeteoAir());
        $this->grid = $this->safeFeed(new IgmcGrid());
        $grid = is_array($this->grid->value) ? $this->grid->value : [];
        $this->sim = $sim ?? new GridSimulator(
            (float) ($grid['peak_mw'] ?? IgmcGrid::FALLBACK_PEAK_MW),
            (float) ($grid['reference'] ?? IgmcGrid::FALLBACK_PEAK_MW)
        );
    }

    public function simulator(): GridSimulator
    {
        return $this->sim;
    }

    public function sources(): array
    {
        $grid = is_array($this->grid->value) ? $this->grid->value : [];
        return [
            'weather' => ['real' => !$this->weather->missing, 'at' => $this->weather->storedAt, 'stale' => $this->weather->stale],
            'air'     => ['real' => !$this->air->missing, 'at' => $this->air->storedAt, 'stale' => $this->air->stale],
            'grid'    => [
                'real'      => !empty($grid['real']),
                'date'      => $grid['date'] ?? null,
                'peak'      => (float) ($grid['peak_mw'] ?? IgmcGrid::FALLBACK_PEAK_MW),
                'peak_time' => $grid['peak_time'] ?? null,
                'history'   => $grid['history'] ?? [],
            ],
        ];
    }

    public function temperatureAt(array $county, int $ts): float
    {
        $hourly = $this->weather->value[$county['slug']]['hourly'] ?? [];
        $key = date('Y-m-d\\TH', $ts);
        return isset($hourly[$key]) ? (float) $hourly[$key] : $this->sim->demoTemperature($county, $ts);
    }

    public function aqiAt(array $county, int $ts): int
    {
        $hourly = $this->air->value[$county['slug']]['hourly'] ?? [];
        $value = $hourly[date('Y-m-d\\TH', $ts)] ?? null;
        return $value !== null ? (int) $value : $this->sim->demoAqi($county, $ts);
    }

    public function hourlyFeed(string $slug): array
    {
        $weather = is_array($this->weather->value) ? ($this->weather->value[$slug] ?? []) : [];
        $air = is_array($this->air->value) ? ($this->air->value[$slug] ?? []) : [];
        return [
            'temp'       => is_array($weather['hourly'] ?? null) ? $weather['hourly'] : [],
            'code'       => is_array($weather['codes'] ?? null) ? $weather['codes'] : [],
            'aqi'        => is_array($air['hourly'] ?? null) ? $air['hourly'] : [],
            'weather_at' => $this->weather->missing ? null : $this->weather->storedAt,
            'air_at'     => $this->air->missing ? null : $this->air->storedAt,
        ];
    }

    public function counties(?int $ts = null): array
    {
        $ts ??= time();
        $rows = [];
        foreach (County::allCached() as $c) {
            $id = (int) $c['id'];
            $weather = $this->weather->value[$c['slug']] ?? null;
            $air = $this->air->value[$c['slug']] ?? null;
            $temp = $weather !== null ? (float) $weather['temp'] : $this->sim->demoTemperature($c, $ts);
            $aqi = $air !== null ? (int) $air['aqi'] : $this->sim->demoAqi($c, $ts);
            $load = $this->sim->countyLoad($c, $ts, $temp);
            $cap = $this->sim->countyCapacity($c);
            $gas = $this->sim->gasPressure($c, $ts, $temp);

            $row = [
                'id'         => $id,
                'slug'       => $c['slug'],
                'name'       => $c['name_fa'],
                'lat'        => (float) $c['lat'],
                'lng'        => (float) $c['lng'],
                'population' => (int) $c['population'],
                'temp'       => $temp,
                'temp_demo'  => $weather === null,
                'humidity'   => $weather['humidity'] ?? null,
                'wind'       => $weather['wind'] ?? null,
                'code'       => $weather['code'] ?? null,
                'aqi'        => $aqi,
                'aqi_demo'   => $air === null,
                'pm25'       => $air['pm25'] ?? null,
                'load'       => $load,
                'capacity'   => $cap,
                'ratio'      => $cap > 0 ? round($load / $cap * 100, 1) : 0,
                'gas'        => $gas,
                'elec_level' => Levels::electricity($load, $cap),
                'gas_level'  => Levels::gas($gas),
                'air_level'  => Levels::air($aqi),
                'demo'       => false,
                'estimate'   => true,
            ];
            $row['level'] = Levels::worst($row['elec_level'], $row['gas_level']);
            $rows[] = $row;
        }
        return $rows;
    }

    public function provinceSeries(int $hours = 24, ?int $now = null): array
    {
        $now ??= time();
        $now = (int) strtotime(date('Y-m-d H:00:00', $now));
        $out = ['labels' => [], 'load' => [], 'capacity' => []];
        $counties = County::allCached();
        for ($i = $hours - 1; $i >= 0; $i--) {
            $ts = $now - $i * 3600;
            $load = 0.0;
            $cap = 0.0;
            foreach ($counties as $c) {
                $load += $this->sim->countyLoad($c, $ts, $this->temperatureAt($c, $ts));
                $cap += $this->sim->countyCapacity($c);
            }
            $out['labels'][] = (int) date('G', $ts);
            $out['load'][] = round($load);
            $out['capacity'][] = round($cap);
        }
        return $out;
    }

    public function provinceLoad(): array
    {
        $now = time();
        $sum = fn (int $ts) => array_sum(array_map(
            fn ($c) => $this->sim->countyLoad($c, $ts, $this->temperatureAt($c, $ts)),
            County::allCached()
        ));
        $today = $sum($now);
        $yesterday = $sum($now - 86400);
        return [
            'now'       => round($today),
            'yesterday' => round($yesterday),
            'change'    => $yesterday > 0 ? round(($today - $yesterday) / $yesterday * 100, 1) : 0,
        ];
    }

    public function countyTrend(string $slug, string $metric, int $points = 8): array
    {
        $county = County::findBySlug($slug);
        if (!$county) {
            return [];
        }
        $now = time();
        $out = [];
        for ($i = $points - 1; $i >= 0; $i--) {
            $ts = $now - $i * 3600;
            $out[] = $metric === 'aqi' ? $this->aqiAt($county, $ts) : $this->temperatureAt($county, $ts);
        }
        return $out;
    }

    public function countyForecast(string $slug, int $hours = 24, ?int $now = null): array
    {
        $county = County::findBySlug($slug);
        if (!$county) {
            return [];
        }
        $now ??= time();
        $start = (int) strtotime(date('Y-m-d H:00:00', $now));
        $cap = $this->sim->countyCapacity($county);
        $out = [];
        for ($i = 0; $i < $hours; $i++) {
            $ts = $start + $i * 3600;
            $load = $this->sim->countyLoad($county, $ts, $this->temperatureAt($county, $ts));
            $out[] = [
                'ts'    => $ts,
                'hour'  => (int) date('G', $ts),
                'ratio' => $cap > 0 ? round($load / $cap * 100) : 0,
                'level' => Levels::electricity($load, $cap),
                'green' => false,
            ];
        }
        foreach ($this->greenWindows($county, $start, $start + $hours * 3600) as [$from, $to]) {
            foreach ($out as &$h) {
                if ($h['ts'] >= $from && $h['ts'] < $to) {
                    $h['green'] = true;
                }
            }
            unset($h);
        }
        return $out;
    }

    public function greenWindow(string $slug, ?int $now = null): ?array
    {
        $county = County::findBySlug($slug);
        if (!$county) {
            return null;
        }
        $now ??= time();
        $day = strtotime(date('Y-m-d 00:00:00', $now));
        $w = $this->bestWindow($county, $day);
        return $w === null ? null : ['from' => (int) date('G', $w[0]), 'to' => (int) date('G', $w[1]), 'past' => $w[1] <= $now];
    }

    private function greenWindows(array $county, int $from, int $to): array
    {
        $out = [];
        for ($day = strtotime(date('Y-m-d 00:00:00', $from)); $day < $to; $day += 86400) {
            $w = $this->bestWindow($county, $day);
            if ($w !== null) {
                $out[] = $w;
            }
        }
        return $out;
    }

    private function bestWindow(array $county, int $day, int $len = 3): ?array
    {
        $cap = $this->sim->countyCapacity($county);
        $best = null;
        $bestAvg = INF;
        for ($h = 8; $h + $len <= 22; $h++) {
            $sum = 0.0;
            for ($k = 0; $k < $len; $k++) {
                $ts = $day + ($h + $k) * 3600;
                $sum += $this->sim->countyLoad($county, $ts, $this->temperatureAt($county, $ts));
            }
            if ($sum / $len < $bestAvg) {
                $bestAvg = $sum / $len;
                $best = [$day + $h * 3600, $day + ($h + $len) * 3600];
            }
        }
        return $cap > 0 ? $best : null;
    }

    public function provinceState(array $counties): array
    {
        $load = array_sum(array_column($counties, 'load'));
        $cap = array_sum(array_column($counties, 'capacity'));
        return [
            'load'  => round($load),
            'cap'   => round($cap),
            'ratio' => $cap > 0 ? round($load / $cap * 100) : 0,
            'level' => Levels::electricity($load, $cap),
        ];
    }

    private function safeFeed(Source $source): Fresh
    {
        try {
            return Feed::read($source);
        } catch (\Throwable) {
            return Fresh::none();
        }
    }
}
