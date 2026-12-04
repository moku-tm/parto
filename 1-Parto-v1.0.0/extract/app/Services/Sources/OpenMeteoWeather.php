<?php
declare(strict_types=1);

namespace App\Services\Sources;

use App\Models\County;
use App\Services\HttpClient;

final class OpenMeteoWeather implements Source
{
    private const ENDPOINT = 'https://api.open-meteo.com/v1/forecast';

    public function name(): string
    {
        return 'open-meteo-weather';
    }

    public function freshFor(): int
    {
        return 900;
    }

    public function staleFor(): int
    {
        return 21600;
    }

    public function fetch(): array
    {
        $counties = County::allCached();
        $query = http_build_query([
            'latitude'       => implode(',', array_map(fn ($c) => (string) (float) $c['lat'], $counties)),
            'longitude'      => implode(',', array_map(fn ($c) => (string) (float) $c['lng'], $counties)),
            'current'        => 'temperature_2m,relative_humidity_2m,apparent_temperature,weather_code,wind_speed_10m',
            'hourly'         => 'temperature_2m,weather_code',
            'past_hours'     => 24,
            'forecast_hours' => 48,
            'timezone'       => 'Asia/Tehran',
        ]);
        $payload = HttpClient::getJson(self::ENDPOINT . '?' . $query);
        $places = array_is_list($payload) ? $payload : [$payload];
        $out = [];
        foreach ($counties as $index => $county) {
            $place = $places[$index] ?? null;
            if (!is_array($place) || !isset($place['current']['temperature_2m'])) {
                continue;
            }
            $out[$county['slug']] = [
                'temp'     => (float) $place['current']['temperature_2m'],
                'feels'    => (float) ($place['current']['apparent_temperature'] ?? $place['current']['temperature_2m']),
                'humidity' => (int) ($place['current']['relative_humidity_2m'] ?? 0),
                'wind'     => (float) ($place['current']['wind_speed_10m'] ?? 0),
                'code'     => (int) ($place['current']['weather_code'] ?? 0),
                'hourly'   => self::series($place['hourly'] ?? [], 'temperature_2m', fn ($v) => (float) $v),
                'codes'    => self::series($place['hourly'] ?? [], 'weather_code', fn ($v) => (int) $v),
            ];
        }
        if ($out === []) {
            throw new \RuntimeException('Open-Meteo returned no county weather');
        }
        return $out;
    }

    private static function series(array $hourly, string $field, callable $cast): array
    {
        $times = $hourly['time'] ?? [];
        $values = $hourly[$field] ?? [];
        $out = [];
        foreach ($times as $i => $time) {
            $value = $values[$i] ?? null;
            $out[substr((string) $time, 0, 13)] = is_numeric($value) ? $cast($value) : null;
        }
        return $out;
    }
}
