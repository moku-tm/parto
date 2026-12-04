<?php
declare(strict_types=1);

namespace App\Services\Sources;

use App\Models\County;
use App\Services\HttpClient;

final class OpenMeteoAir implements Source
{
    private const ENDPOINT = 'https://air-quality-api.open-meteo.com/v1/air-quality';

    public function name(): string
    {
        return 'open-meteo-air';
    }

    public function freshFor(): int
    {
        return 1800;
    }

    public function staleFor(): int
    {
        return 21600;
    }

    public function fetch(): array
    {
        $counties = County::allCached();
        $query = http_build_query([
            'latitude'  => implode(',', array_map(fn ($c) => (string) (float) $c['lat'], $counties)),
            'longitude' => implode(',', array_map(fn ($c) => (string) (float) $c['lng'], $counties)),
            'current'   => 'us_aqi,pm2_5,pm10',
            'hourly'    => 'us_aqi',
            'past_hours' => 12,
            'forecast_hours' => 24,
            'timezone'  => 'Asia/Tehran',
        ]);
        $payload = HttpClient::getJson(self::ENDPOINT . '?' . $query);
        $places = array_is_list($payload) ? $payload : [$payload];
        $out = [];
        foreach ($counties as $index => $county) {
            $current = $places[$index]['current'] ?? null;
            $hourly = $places[$index]['hourly'] ?? [];
            if (!is_array($current) || !is_numeric($current['us_aqi'] ?? null)) {
                continue;
            }
            $out[$county['slug']] = [
                'aqi'  => (int) $current['us_aqi'],
                'pm25' => (float) ($current['pm2_5'] ?? 0),
                'pm10' => (float) ($current['pm10'] ?? 0),
                'hourly' => array_combine(
                    array_map(fn ($t) => substr((string) $t, 0, 13), $hourly['time'] ?? []),
                    array_map(fn ($v) => $v === null ? null : (int) $v, $hourly['us_aqi'] ?? [])
                ) ?: [],
            ];
        }
        if ($out === []) {
            throw new \RuntimeException('Open-Meteo returned no county air quality');
        }
        return $out;
    }
}
