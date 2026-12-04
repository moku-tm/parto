<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Logger;
use App\Models\County;

final class Locator
{
    public const COOKIE = 'parto_loc';
    private const MAX_KM = 450;
    private const IP_TTL = 2592000;

    public static function current(): ?array
    {
        $raw = $_COOKIE[self::COOKIE] ?? '';
        if (!is_string($raw) || $raw === '') {
            return self::fromAccount();
        }
        $data = json_decode($raw, true);
        if (!is_array($data) || !isset($data['slug']) || !is_string($data['slug'])) {
            return self::fromAccount();
        }
        $county = County::findBySlug($data['slug']);
        if ($county === null) {
            return null;
        }
        return [
            'slug'     => (string) $county['slug'],
            'province' => (string) $county['name_fa'],
            'city'     => mb_substr(trim((string) ($data['city'] ?? '')), 0, 100),
            'source'   => in_array($data['src'] ?? '', ['gps', 'ip', 'pick', 'default'], true) ? $data['src'] : 'ip',
        ];
    }

    public static function fromCoords(float $lat, float $lng, string $source): ?array
    {
        if ($lat < 24 || $lat > 40.5 || $lng < 43.5 || $lng > 63.5) {
            return null;
        }
        $province = self::nearest(County::allCached(), $lat, $lng);
        if ($province === null || $province['km'] > self::MAX_KM) {
            return null;
        }
        $city = '';
        try {
            $subs = Database::query('SELECT name_fa, lat, lng FROM subregions WHERE province_id = ?', [(int) $province['row']['id']])->fetchAll();
            $near = self::nearest($subs, $lat, $lng);
            if ($near !== null && $near['km'] < 80) {
                $city = (string) $near['row']['name_fa'];
            }
        } catch (\Throwable $e) {
            Logger::warning('locator subregions failed: ' . $e->getMessage());
        }
        return [
            'slug'     => (string) $province['row']['slug'],
            'province' => (string) $province['row']['name_fa'],
            'province_id' => (int) $province['row']['id'],
            'city'     => $city !== '' ? $city : (string) $province['row']['name_fa'],
            'source'   => $source,
            'lat'      => round($lat, 4),
            'lng'      => round($lng, 4),
        ];
    }

    public static function fromIp(string $ip): ?array
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }
        $key = 'geoip:' . hash('sha256', $ip);
        $point = Cache::get($key);
        if (!is_array($point)) {
            $point = self::lookup($ip);
            if ($point !== null) {
                Cache::set($key, $point, self::IP_TTL);
            }
        }
        if (!is_array($point) || ($point['country'] ?? '') !== 'IR') {
            return null;
        }
        return self::fromCoords((float) $point['lat'], (float) $point['lng'], 'ip');
    }

    public static function remember(array $loc): void
    {
        $value = json_encode(['slug' => $loc['slug'], 'city' => $loc['city'], 'src' => $loc['source']], JSON_UNESCAPED_UNICODE);
        $opts = ['expires' => time() + 31536000, 'path' => \App\Core\Request::basePath() ?: '/', 'samesite' => 'Lax', 'secure' => \App\Core\Request::isHttps(), 'httponly' => false];
        setcookie(self::COOKIE, (string) $value, $opts);
        setcookie('parto_c', (string) $loc['slug'], $opts);
        $_COOKIE[self::COOKIE] = (string) $value;
        $_COOKIE['parto_c'] = (string) $loc['slug'];
        $uid = Auth::id();
        if ($uid === null || empty($loc['province_id'])) {
            return;
        }
        try {
            Database::query(
                'INSERT INTO user_locations (user_id, province_id, city, source, lat, lng, located_at) VALUES (?, ?, ?, ?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE province_id = VALUES(province_id), city = VALUES(city), source = VALUES(source), lat = VALUES(lat), lng = VALUES(lng), located_at = NOW()',
                [$uid, (int) $loc['province_id'], (string) $loc['city'], (string) $loc['source'], $loc['lat'] ?? null, $loc['lng'] ?? null]
            );
        } catch (\Throwable $e) {
            Logger::warning('locator save failed: ' . $e->getMessage());
        }
    }

    public static function byPick(string $slug): ?array
    {
        $county = County::findBySlug($slug);
        if ($county === null) {
            return null;
        }
        return [
            'slug' => (string) $county['slug'],
            'province' => (string) $county['name_fa'],
            'province_id' => (int) $county['id'],
            'city' => (string) $county['name_fa'],
            'source' => 'pick',
            'lat' => null,
            'lng' => null,
        ];
    }

    public static function capital(): ?array
    {
        foreach (County::allCached() as $c) {
            if ($c['slug'] === 'تهران' || trim((string) $c['name_fa']) === 'تهران') {
                $loc = self::byPick((string) $c['slug']);
                if ($loc !== null) {
                    $loc['source'] = 'default';
                }
                return $loc;
            }
        }
        return null;
    }

    private static function fromAccount(): ?array
    {
        $uid = Auth::id();
        if ($uid === null) {
            return null;
        }
        try {
            $row = Database::query('SELECT c.slug, c.name_fa, l.city, l.source FROM user_locations l JOIN counties c ON c.id = l.province_id WHERE l.user_id = ?', [$uid])->fetch();
        } catch (\Throwable) {
            return null;
        }
        if (!$row) {
            return null;
        }
        return ['slug' => (string) $row['slug'], 'province' => (string) $row['name_fa'], 'city' => (string) $row['city'], 'source' => (string) $row['source']];
    }

    private static function lookup(string $ip): ?array
    {
        $tries = [
            ['https://ipwho.is/' . rawurlencode($ip) . '?fields=success,country_code,latitude,longitude', fn ($d) => ($d['success'] ?? false) ? ['country' => (string) ($d['country_code'] ?? ''), 'lat' => $d['latitude'] ?? null, 'lng' => $d['longitude'] ?? null] : null],
            ['http://ip-api.com/json/' . rawurlencode($ip) . '?fields=status,countryCode,lat,lon', fn ($d) => ($d['status'] ?? '') === 'success' ? ['country' => (string) ($d['countryCode'] ?? ''), 'lat' => $d['lat'] ?? null, 'lng' => $d['lon'] ?? null] : null],
        ];
        foreach ($tries as [$url, $map]) {
            try {
                $point = $map(HttpClient::getJson($url, 4, 0));
                if ($point !== null && is_numeric($point['lat']) && is_numeric($point['lng'])) {
                    return $point;
                }
            } catch (\Throwable $e) {
                Logger::warning('geoip failed: ' . $e->getMessage());
            }
        }
        return null;
    }

    private static function nearest(array $rows, float $lat, float $lng): ?array
    {
        $best = null;
        foreach ($rows as $row) {
            if (!is_numeric($row['lat'] ?? null) || !is_numeric($row['lng'] ?? null)) {
                continue;
            }
            $km = self::km($lat, $lng, (float) $row['lat'], (float) $row['lng']);
            if ($best === null || $km < $best['km']) {
                $best = ['row' => $row, 'km' => $km];
            }
        }
        return $best;
    }

    private static function km(float $a1, float $o1, float $a2, float $o2): float
    {
        $r = 6371.0;
        $da = deg2rad($a2 - $a1);
        $do = deg2rad($o2 - $o1);
        $h = sin($da / 2) ** 2 + cos(deg2rad($a1)) * cos(deg2rad($a2)) * sin($do / 2) ** 2;
        return 2 * $r * asin(min(1, sqrt($h)));
    }
}
