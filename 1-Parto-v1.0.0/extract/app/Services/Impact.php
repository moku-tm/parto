<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\County;

final class Impact
{
    public const SITE = 'parto.moku.ir';

    public static function forVisitor(string $hash, ?int $now = null): array
    {
        $now ??= time();
        $rows = self::rows(
            'SELECT x.at, x.county_slug FROM (' . LiveStats::SUPPORT_ROWS . ') x WHERE x.who = ? ORDER BY x.at DESC',
            [$hash]
        );
        if ($rows === []) {
            return [
                'ok'      => true,
                'ready'   => false,
                'message' => 'هنوز همراهی ثبت نکردی؛ اول دکمهٔ «من همراهم» رو بزن تا کارتت ساخته بشه.',
            ];
        }

        $today = date('Y-m-d', $now);
        $slug = self::latestSlug($rows);
        $county = $slug !== null ? County::findBySlug($slug) : null;
        $name = $county['name_fa'] ?? ($slug !== null ? self::legacyName($slug) : null);

        $days = array_values(array_unique(array_map(fn ($r) => date('Y-m-d', strtotime((string) $r['at'])), $rows)));
        $countyToday = $slug !== null ? self::countyToday($slug) : 0;
        $state = self::countyState($county);

        return [
            'ok'           => true,
            'ready'        => true,
            'province'     => $name ?? 'ایران',
            'level'        => $state['level'],
            'levelWord'    => level_label($state['level']),
            'total'        => count($rows),
            'days'         => count($days),
            'streak'       => self::streak($days, $now),
            'todayMine'    => in_array($today, $days, true),
            'rank'         => $slug !== null ? self::rankToday($hash, $slug) : null,
            'countyToday'  => $countyToday,
            'countryToday' => self::count('SELECT COUNT(DISTINCT x.who) FROM (' . LiveStats::SUPPORT_ROWS . ') x WHERE x.at >= CURDATE()'),
            'saving'       => self::saving($state),
            'date'         => ['jalali' => jdate('long', $now), 'miladi' => miladi_date($now)],
            'site'         => self::SITE,
        ];
    }

    private static function latestSlug(array $rows): ?string
    {
        foreach ($rows as $row) {
            if (!empty($row['county_slug'])) {
                return (string) $row['county_slug'];
            }
        }
        return null;
    }

    private static function legacyName(string $slug): ?string
    {
        $name = self::rows('SELECT name_fa FROM counties WHERE slug = ? AND part_id IS NULL LIMIT 1', [$slug])[0]['name_fa'] ?? null;
        return $name !== null ? (string) $name : null;
    }

    private static function streak(array $days, int $now): int
    {
        $set = array_flip($days);
        $day = date('Y-m-d', $now);
        if (!isset($set[$day])) {
            $day = date('Y-m-d', strtotime($day . ' -1 day'));
            if (!isset($set[$day])) {
                return 0;
            }
        }
        $n = 0;
        while (isset($set[$day])) {
            $n++;
            $day = date('Y-m-d', strtotime($day . ' -1 day'));
        }
        return $n;
    }

    private static function rankToday(string $hash, string $slug): ?int
    {
        $mine = self::rows(
            'SELECT MIN(x.at) AS first FROM (' . LiveStats::SUPPORT_ROWS . ') x WHERE x.who = ? AND x.county_slug = ? AND x.at >= CURDATE()',
            [$hash, $slug]
        )[0]['first'] ?? null;
        if ($mine === null) {
            return null;
        }
        return 1 + self::count(
            'SELECT COUNT(*) FROM (SELECT x.who, MIN(x.at) AS first FROM (' . LiveStats::SUPPORT_ROWS . ') x
             WHERE x.county_slug = ? AND x.at >= CURDATE() GROUP BY x.who) y WHERE y.first < ?',
            [$slug, $mine]
        );
    }

    private static function countyToday(string $slug): int
    {
        return self::count(
            'SELECT COUNT(DISTINCT x.who) FROM (' . LiveStats::SUPPORT_ROWS . ') x WHERE x.county_slug = ? AND x.at >= CURDATE()',
            [$slug]
        );
    }

    private static function countyState(?array $county): array
    {
        try {
            $snap = new Snapshot();
            $rows = $snap->counties();
            foreach ($rows as $row) {
                if ($county !== null && $row['slug'] === $county['slug']) {
                    return ['level' => $row['elec_level'], 'load' => (float) $row['load'], 'population' => (int) $row['population']];
                }
            }
            $state = $snap->provinceState($rows);
            return ['level' => $state['level'], 'load' => (float) $state['load'], 'population' => GridSimulator::IRAN_POPULATION];
        } catch (\Throwable) {
            return ['level' => 'green', 'load' => 0.0, 'population' => 0];
        }
    }

    private static function saving(array $state): array
    {
        $population = $state['population'] > 0 ? $state['population'] : GridSimulator::IRAN_POPULATION;
        $watts = $state['load'] * 1000000 * Scenario::HOME_SHARE * Scenario::HOME_SAVING / $population;
        [$value, $unit] = $watts >= 1000 ? [fa_number($watts / 1000, 1), 'کیلووات'] : [fa_number($watts, $watts < 10 ? 1 : 0), 'وات'];
        return ['watts' => round($watts, 1), 'value' => $value, 'unit' => $unit];
    }

    private static function rows(string $sql, array $params = []): array
    {
        try {
            return Database::query($sql, $params)->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    private static function count(string $sql, array $params = []): int
    {
        try {
            return (int) Database::query($sql, $params)->fetchColumn();
        } catch (\Throwable) {
            return 0;
        }
    }
}
