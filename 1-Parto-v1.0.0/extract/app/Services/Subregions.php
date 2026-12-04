<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Cache;
use App\Core\Logger;
use App\Models\County;
use App\Models\Subregion;
use App\Services\Sources\NeshanRegion;

final class Subregions
{
    private const WEATHER = 'https://api.open-meteo.com/v1/forecast';
    private const AIR = 'https://air-quality-api.open-meteo.com/v1/air-quality';
    private const SOURCE = 'Open-Meteo';
    private const ESTIMATE = 'برآورد';
    private const TTL = 1800;

    public static function forSlug(string $slug): ?array
    {
        $province = County::findBySlug($slug);
        if ($province === null) {
            return null;
        }
        return Cache::remember('subregions:api:' . (int) $province['id'], 300, fn () => self::build($province));
    }

    private static function build(array $province): array
    {
        $id = (int) $province['id'];
        try {
            $rows = Subregion::forProvince($id);
            if ($rows === [] && NeshanRegion::ensureSubregions($province)) {
                $rows = Subregion::forProvince($id);
            }
        } catch (\Throwable $e) {
            Logger::warning('subregions read failed: ' . $e->getMessage());
            $rows = [];
        }
        $state = self::provinceState($province['slug']);
        $weather = $rows === [] ? [] : self::conditions($id, $rows);
        $total = (int) $province['population'];
        if ($total <= 0) {
            $total = array_sum(array_map(fn ($r) => (int) $r['population'], $rows));
        }
        $items = [];
        foreach ($rows as $index => $row) {
            $temp = $weather['temp'][$index] ?? null;
            $aqi = $weather['aqi'][$index] ?? null;
            $population = (int) $row['population'];
            $share = $state !== null && $population > 0 && $total > 0 ? $population / $total : null;
            $load = $share !== null ? round($state['load'] * $share, 1) : null;
            $capacity = $share !== null ? round($state['capacity'] * $share, 1) : null;
            $items[] = [
                'name'        => $row['name_fa'],
                'slug'        => $row['slug'],
                'lat'         => (float) $row['lat'],
                'lng'         => (float) $row['lng'],
                'population'  => $population,
                'temp'        => $temp,
                'temp_level'  => $temp === null ? null : self::tempLevel($temp),
                'aqi'         => $aqi,
                'air_level'   => $aqi === null ? null : Levels::air($aqi),
                'load'        => $load,
                'capacity'    => $capacity,
                'ratio'       => $load !== null && $capacity > 0 ? round($load / $capacity * 100, 1) : null,
                'elec_level'  => $load !== null ? Levels::electricity($load, (float) $capacity) : null,
                'gas'         => $share !== null ? round($state['gas']) : null,
                'gas_level'   => $share !== null ? Levels::gas((float) $state['gas']) : null,
                'share'       => $share !== null ? round($share, 4) : null,
                'estimate'    => true,
            ];
        }
        return [
            'ok'       => true,
            'province' => ['slug' => $province['slug'], 'name' => $province['name_fa']],
            'items'    => $items,
            'empty'    => $items === [],
            'sources'  => [
                'temp' => ($weather['temp'] ?? []) !== [] ? self::SOURCE : null,
                'air'  => ($weather['aqi'] ?? []) !== [] ? self::SOURCE : null,
                'load' => self::ESTIMATE,
                'gas'  => self::ESTIMATE,
            ],
        ];
    }

    private static function provinceState(string $slug): ?array
    {
        foreach ((new Snapshot())->counties() as $row) {
            if ($row['slug'] === $slug) {
                return ['load' => (float) $row['load'], 'capacity' => (float) $row['capacity'], 'gas' => (float) $row['gas']];
            }
        }
        return null;
    }

    private static function conditions(int $provinceId, array $rows): array
    {
        $key = 'subregions:wx:' . $provinceId . ':' . md5(implode('|', array_map(fn ($r) => $r['neshan_id'], $rows)));
        $cached = Cache::get($key);
        if (is_array($cached)) {
            return $cached;
        }
        $coords = [
            'latitude'  => implode(',', array_map(fn ($r) => (string) (float) $r['lat'], $rows)),
            'longitude' => implode(',', array_map(fn ($r) => (string) (float) $r['lng'], $rows)),
            'timezone'  => 'Asia/Tehran',
        ];
        $out = [
            'temp' => self::pick(self::WEATHER, $coords + ['current' => 'temperature_2m'], 'temperature_2m', fn ($v) => round((float) $v, 1), count($rows)),
            'aqi'  => self::pick(self::AIR, $coords + ['current' => 'us_aqi'], 'us_aqi', fn ($v) => (int) $v, count($rows)),
        ];
        Cache::set($key, $out, $out['temp'] !== [] && $out['aqi'] !== [] ? self::TTL : 120);
        return $out;
    }

    private static function pick(string $endpoint, array $query, string $field, callable $cast, int $count): array
    {
        try {
            $payload = HttpClient::getJson($endpoint . '?' . http_build_query($query));
        } catch (\Throwable $e) {
            Logger::warning('subregion conditions failed: ' . $e->getMessage());
            return [];
        }
        $places = array_is_list($payload) ? $payload : [$payload];
        $out = [];
        for ($i = 0; $i < $count; $i++) {
            $value = $places[$i]['current'][$field] ?? null;
            if (is_numeric($value)) {
                $out[$i] = $cast($value);
            }
        }
        return $out;
    }

    private static function tempLevel(float $temp): string
    {
        return match (true) {
            $temp < 0  => 'red',
            $temp < 6  => 'orange',
            $temp < 12 => 'yellow',
            default    => 'green',
        };
    }
}
