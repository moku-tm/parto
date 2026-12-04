<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\CountyShape;

final class MapData
{
    public static function features(array $counties, ?string $focus = null): array
    {
        try {
            $shapes = CountyShape::geometries();
        } catch (\Throwable) {
            $shapes = [];
        }
        $features = [];
        foreach ($counties as $county) {
            $shape = $shapes[$county['slug']] ?? null;
            $properties = [
                'slug'     => $county['slug'],
                'name'     => $county['name'],
                'level'    => $county['elec_level'],
                'word'     => sky_word($county['elec_level']),
                'ratio'    => fa_digits((string) round($county['ratio'])),
                'temp'     => fa_digits((string) round($county['temp'])),
                'aqi'      => fa_digits((string) $county['aqi']),
                'aqiWord'  => aqi_word($county['air_level']),
                'load'     => fa_number($county['load']),
                'capacity' => fa_number($county['capacity']),
                'gas'      => fa_digits((string) round($county['gas'])),
                'gasWord'  => level_label($county['gas_level']),
                'gasLevel' => $county['gas_level'],
                'airLevel' => $county['air_level'],
                'tempValue' => round((float) $county['temp'], 1),
                'aqiValue' => (int) $county['aqi'],
                'ratioValue' => round((float) $county['ratio'], 1),
                'gasValue' => round((float) $county['gas']),
                'focus'    => $focus === null || $focus === $county['slug'],
            ];
            $features[] = [
                'type'       => 'Feature',
                'id'         => (int) $county['id'],
                'properties' => $properties,
                'geometry'   => $shape['geometry'] ?? ['type' => 'Point', 'coordinates' => [$county['lng'], $county['lat']]],
            ];
        }
        return ['type' => 'FeatureCollection', 'features' => $features];
    }
}
