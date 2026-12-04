<?php
declare(strict_types=1);

namespace App\Services\Sources;

use App\Core\Cache;
use App\Core\Database;
use App\Core\Logger;
use App\Models\County;
use App\Models\CountyShape;
use App\Models\Setting;
use App\Models\Subregion;
use App\Services\HttpClient;

final class NeshanRegion
{
    private const ENDPOINT = 'https://api.neshan.org/v2/region';
    private const WIKIDATA = 'https://query.wikidata.org/sparql';
    private const PROVINCE_TOLERANCE = 0.005;
    private const SUBREGION_TOLERANCE = 0.002;

    public static function key(): string
    {
        try {
            return trim((string) Setting::value('neshan_service_key', ''));
        } catch (\Throwable) {
            return '';
        }
    }

    public static function ensure(): bool
    {
        if (self::key() === '' || Cache::get('region-sync-attempt')) {
            return false;
        }
        Cache::set('region-sync-attempt', 1, 300);
        try {
            self::sync();
            return true;
        } catch (\Throwable $e) {
            Logger::warning('region sync failed: ' . $e->getMessage());
            return false;
        }
    }

    public static function sync(): array
    {
        $key = self::key();
        if ($key === '') {
            throw new \RuntimeException('Neshan service key is not set');
        }
        $rows = HttpClient::getJson(self::ENDPOINT . '/provinces/geometry', 60, 1, ['Api-Key: ' . $key]);
        $population = self::population();
        $saved = [];
        foreach ($rows as $row) {
            if (!is_array($row) || !isset($row['id'], $row['name'])) {
                continue;
            }
            $geometry = self::fromWkt((string) ($row['geometry'] ?? ''), self::PROVINCE_TOLERANCE);
            if ($geometry === null) {
                continue;
            }
            $name = self::shortName((string) $row['name']);
            $slug = self::slug($name);
            [$lng, $lat] = self::center($geometry);
            Database::query(
                'INSERT INTO counties (slug, neshan_id, name_fa, lat, lng, population, synced_at) VALUES (?, ?, ?, ?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE slug = VALUES(slug), name_fa = VALUES(name_fa), lat = VALUES(lat), lng = VALUES(lng), population = VALUES(population), synced_at = VALUES(synced_at)',
                [$slug, (int) $row['id'], $name, round($lat, 6), round($lng, 6), (int) ($population[self::normal($name)] ?? 0)]
            );
            CountyShape::store($slug, $geometry, 'neshan');
            $saved[] = $slug;
        }
        if ($saved === []) {
            throw new \RuntimeException('Neshan returned no provinces');
        }
        Cache::forget('counties:all');
        return $saved;
    }

    public static function ensureSubregions(array $province): bool
    {
        $id = (int) ($province['id'] ?? 0);
        $lock = 'subregion-sync-attempt:' . $id;
        if ($id === 0 || empty($province['neshan_id']) || self::key() === '' || Cache::get($lock)) {
            return false;
        }
        Cache::set($lock, 1, 300);
        try {
            return self::syncSubregions($province) !== [];
        } catch (\Throwable $e) {
            Logger::warning('subregion sync failed: ' . $e->getMessage());
            return false;
        }
    }

    public static function syncSubregions(array $province): array
    {
        $key = self::key();
        if ($key === '') {
            throw new \RuntimeException('Neshan service key is not set');
        }
        $provinceId = (int) ($province['id'] ?? 0);
        $neshanId = (int) ($province['neshan_id'] ?? 0);
        if ($provinceId === 0 || $neshanId === 0) {
            throw new \RuntimeException('Province is not synced with Neshan');
        }
        $rows = HttpClient::getJson(self::ENDPOINT . '/provinces/' . $neshanId . '/cities/geometry', 60, 1, ['Api-Key: ' . $key]);
        $population = self::subregionPopulation((string) $province['name_fa']);
        $saved = [];
        foreach ($rows as $row) {
            if (!is_array($row) || !isset($row['id'], $row['name'])) {
                continue;
            }
            $geometry = self::fromWkt((string) ($row['geometry'] ?? ''), self::SUBREGION_TOLERANCE);
            if ($geometry === null) {
                continue;
            }
            $name = self::subregionName((string) $row['name']);
            [$lng, $lat] = self::center($geometry);
            Database::query(
                'INSERT INTO subregions (province_id, neshan_id, slug, name_fa, lat, lng, population, synced_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE province_id = VALUES(province_id), slug = VALUES(slug), name_fa = VALUES(name_fa), lat = VALUES(lat), lng = VALUES(lng), population = VALUES(population), synced_at = VALUES(synced_at)',
                [$provinceId, (int) $row['id'], self::slug($name), $name, round($lat, 6), round($lng, 6), (int) ($population[self::normal($name)] ?? 0)]
            );
            $saved[] = self::slug($name);
        }
        Subregion::forget($provinceId);
        return $saved;
    }

    private static function subregionName(string $name): string
    {
        $name = str_replace(['ي', 'ك'], ['ی', 'ک'], trim($name));
        return trim((string) preg_replace('/^شهرستان\s+/u', '', $name));
    }

    private static function subregionPopulation(string $province): array
    {
        $query = 'SELECT ?fa (MAX(?pop) AS ?population) WHERE { ?prov rdfs:label ' . json_encode('استان ' . $province, JSON_UNESCAPED_UNICODE) . '@fa. ?p wdt:P131 ?prov; wdt:P31 wd:Q137535; wdt:P1082 ?pop. ?p rdfs:label ?fa FILTER(lang(?fa) = "fa") } GROUP BY ?fa';
        try {
            $data = HttpClient::getJson(self::WIKIDATA . '?' . http_build_query(['query' => $query, 'format' => 'json']), 30, 1, ['Accept: application/sparql-results+json', 'User-Agent: Parto/1.0 (https://parto.moku.ir)']);
        } catch (\Throwable $e) {
            Logger::warning('wikidata subregion population failed: ' . $e->getMessage());
            return [];
        }
        $out = [];
        foreach ($data['results']['bindings'] ?? [] as $b) {
            $out[self::normal(self::subregionName((string) ($b['fa']['value'] ?? '')))] = (int) ($b['population']['value'] ?? 0);
        }
        return $out;
    }

    private static function population(): array
    {
        $query = 'SELECT ?fa (MAX(?pop) AS ?population) WHERE { ?p wdt:P31 wd:Q1344695; wdt:P1082 ?pop. ?p rdfs:label ?fa FILTER(lang(?fa) = "fa") } GROUP BY ?fa';
        try {
            $data = HttpClient::getJson(self::WIKIDATA . '?' . http_build_query(['query' => $query, 'format' => 'json']), 30, 1, ['Accept: application/sparql-results+json', 'User-Agent: Parto/1.0 (https://parto.moku.ir)']);
        } catch (\Throwable $e) {
            Logger::warning('wikidata population failed: ' . $e->getMessage());
            return [];
        }
        $out = [];
        foreach ($data['results']['bindings'] ?? [] as $b) {
            $out[self::normal(self::shortName((string) ($b['fa']['value'] ?? '')))] = (int) ($b['population']['value'] ?? 0);
        }
        return $out;
    }

    private static function shortName(string $name): string
    {
        $name = str_replace(['ي', 'ك'], ['ی', 'ک'], trim($name));
        return trim((string) preg_replace('/^استان\s+/u', '', $name));
    }

    private static function normal(string $name): string
    {
        return str_replace([' ', '‌', 'ي', 'ك'], ['', '', 'ی', 'ک'], $name);
    }

    public static function slug(string $name): string
    {
        return trim((string) preg_replace('/[\s‌]+/u', '-', $name), '-');
    }

    private static function center(array $geometry): array
    {
        $polygons = $geometry['type'] === 'Polygon' ? [$geometry['coordinates']] : $geometry['coordinates'];
        $best = null;
        $bestArea = -1.0;
        foreach ($polygons as $polygon) {
            $ring = $polygon[0] ?? [];
            $area = 0.0;
            $cx = 0.0;
            $cy = 0.0;
            $n = count($ring);
            for ($i = 0; $i < $n - 1; $i++) {
                $f = $ring[$i][0] * $ring[$i + 1][1] - $ring[$i + 1][0] * $ring[$i][1];
                $area += $f;
                $cx += ($ring[$i][0] + $ring[$i + 1][0]) * $f;
                $cy += ($ring[$i][1] + $ring[$i + 1][1]) * $f;
            }
            if (abs($area) > $bestArea && $area != 0.0) {
                $bestArea = abs($area);
                $best = [$cx / (3 * $area), $cy / (3 * $area)];
            }
        }
        return $best ?? [53.7, 32.4];
    }

    private static function simplify(array $points, float $tolerance): array
    {
        $n = count($points);
        if ($n < 5 || $tolerance <= 0) {
            return $points;
        }
        $keep = array_fill(0, $n, false);
        $keep[0] = $keep[$n - 1] = true;
        $stack = [[0, $n - 1]];
        $sq = $tolerance * $tolerance;
        while ($stack) {
            [$a, $b] = array_pop($stack);
            $ax = $points[$a][0];
            $ay = $points[$a][1];
            $dx = $points[$b][0] - $ax;
            $dy = $points[$b][1] - $ay;
            $len = $dx * $dx + $dy * $dy;
            $max = 0.0;
            $index = -1;
            for ($i = $a + 1; $i < $b; $i++) {
                $px = $points[$i][0] - $ax;
                $py = $points[$i][1] - $ay;
                if ($len > 0) {
                    $t = max(0, min(1, ($px * $dx + $py * $dy) / $len));
                    $ex = $px - $t * $dx;
                    $ey = $py - $t * $dy;
                } else {
                    $ex = $px;
                    $ey = $py;
                }
                $d = $ex * $ex + $ey * $ey;
                if ($d > $max) {
                    $max = $d;
                    $index = $i;
                }
            }
            if ($index !== -1 && $max > $sq) {
                $keep[$index] = true;
                $stack[] = [$a, $index];
                $stack[] = [$index, $b];
            }
        }
        $out = [];
        foreach ($points as $i => $p) {
            if ($keep[$i]) {
                $out[] = $p;
            }
        }
        return $out;
    }

    public static function fromWkt(string $wkt, float $tolerance = 0.0): ?array
    {
        $wkt = trim($wkt);
        if (!preg_match('/^(MULTIPOLYGON|POLYGON)\s*\((.*)\)$/is', $wkt, $match)) {
            return null;
        }
        $polygons = strtoupper($match[1]) === 'POLYGON' ? ['(' . $match[2] . ')'] : self::splitGroups($match[2]);
        $coordinates = [];
        foreach ($polygons as $polygon) {
            $rings = [];
            foreach (self::splitGroups(substr(trim($polygon), 1, -1)) as $ringIndex => $ring) {
                $points = [];
                foreach (explode(',', trim($ring, '() ')) as $pair) {
                    $parts = preg_split('/\s+/', trim($pair));
                    if (count($parts) >= 2) {
                        $points[] = [round((float) $parts[0], 5), round((float) $parts[1], 5)];
                    }
                }
                $points = self::simplify($points, $tolerance);
                if (count($points) >= 4) {
                    $rings[] = $points;
                } elseif ($ringIndex === 0) {
                    break;
                }
            }
            if ($rings) {
                $coordinates[] = $rings;
            }
        }
        if ($coordinates === []) {
            return null;
        }
        return count($coordinates) === 1
            ? ['type' => 'Polygon', 'coordinates' => $coordinates[0]]
            : ['type' => 'MultiPolygon', 'coordinates' => $coordinates];
    }

    private static function splitGroups(string $text): array
    {
        $groups = [];
        $depth = 0;
        $current = '';
        foreach (str_split($text) as $char) {
            if ($char === '(') {
                $depth++;
            }
            if ($char === ')') {
                $depth--;
            }
            if ($char === ',' && $depth === 0) {
                $groups[] = trim($current);
                $current = '';
                continue;
            }
            $current .= $char;
        }
        if (trim($current) !== '') {
            $groups[] = trim($current);
        }
        return $groups;
    }
}
