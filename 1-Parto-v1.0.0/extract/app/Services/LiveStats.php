<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Cache;
use App\Core\Database;
use App\Models\Alert;
use App\Models\Setting;
use App\Models\SupportClick;

final class LiveStats
{
    public const CACHE_KEY = 'live:stats';
    public const TTL = 30;
    public const GOALS = [
        'live_goal_visitors' => 50,
        'live_goal_support'  => 100,
        'live_goal_surveys'  => 30,
    ];

    public const SUPPORT_ROWS = "SELECT s.session_hash AS who, s.created_at AS at, c.slug AS county_slug FROM support_clicks s
            LEFT JOIN counties c ON c.id = s.county_id AND c.part_id IS NULL
        UNION ALL
        SELECT t.visitor_hash AS who, t.created_at AS at, t.county_slug FROM support_taps t
        WHERE NOT EXISTS (
            SELECT 1 FROM support_clicks s2 JOIN counties c2 ON c2.id = s2.county_id AND c2.part_id IS NULL
            WHERE s2.session_hash = t.visitor_hash AND c2.slug = t.county_slug AND DATE(s2.created_at) = t.day
        )";

    public static function cached(): array
    {
        return Cache::remember(self::CACHE_KEY, self::TTL, fn () => self::build());
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public static function goals(): array
    {
        $out = [];
        foreach (self::GOALS as $key => $default) {
            try {
                $value = (int) Setting::value($key, (string) $default);
            } catch (\Throwable) {
                $value = $default;
            }
            $out[$key] = $value > 0 ? $value : $default;
        }
        return $out;
    }

    public static function build(?int $now = null): array
    {
        $now ??= time();
        $goals = self::goals();
        $visitors = self::int('SELECT COUNT(DISTINCT session_hash) FROM page_views');
        $support = self::int('SELECT COUNT(*) FROM (' . self::SUPPORT_ROWS . ') x');
        $surveys = self::int('SELECT COUNT(*) FROM survey_responses');

        return [
            'ok'       => true,
            'cards'    => [
                'visitors' => self::card($visitors, $goals['live_goal_visitors'], [
                    'accounts' => self::int("SELECT COUNT(*) FROM users WHERE role = ?", ['user']),
                    'today'    => self::int('SELECT COUNT(DISTINCT session_hash) FROM page_views WHERE created_at >= CURDATE()'),
                ]),
                'support'  => self::card($support, $goals['live_goal_support'], [
                    'today' => self::int('SELECT COUNT(*) FROM (' . self::SUPPORT_ROWS . ') x WHERE x.at >= CURDATE()'),
                ]),
                'surveys'  => self::card($surveys, $goals['live_goal_surveys'], [
                    'today' => self::int('SELECT COUNT(*) FROM survey_responses WHERE created_at >= CURDATE()'),
                ]),
            ],
            'hours'    => self::hours($now),
            'counties' => self::topCounties(),
            'alert'    => self::alert(),
            'saving'   => self::saving($support),
            'updated'  => [
                'ts'     => $now,
                'jalali' => jdate('datetime', $now),
                'miladi' => miladi_date($now) . '، ' . fa_digits(date('H:i', $now)),
            ],
        ];
    }

    public static function supportBetween(string $start, string $end): int
    {
        return self::int('SELECT COUNT(*) FROM (' . self::SUPPORT_ROWS . ') x WHERE x.at BETWEEN ? AND ?', [$start, $end]);
    }

    public static function supportByCountyBetween(string $start, string $end): array
    {
        return self::pairs(
            'SELECT x.county_slug, COUNT(*) FROM (' . self::SUPPORT_ROWS . ') x WHERE x.at BETWEEN ? AND ? AND x.county_slug IS NOT NULL GROUP BY x.county_slug',
            [$start, $end]
        );
    }

    private static function card(int $value, int $goal, array $extra): array
    {
        return [
            'value' => $value,
            'goal'  => $goal,
            'pct'   => $goal > 0 ? min(100, (int) floor($value / $goal * 100)) : 0,
        ] + $extra;
    }

    private static function hours(int $now): array
    {
        $start = (int) strtotime(date('Y-m-d H:00:00', $now)) - 23 * 3600;
        $from = date('Y-m-d H:i:s', $start);
        $fmt = '%Y-%m-%d %H';
        $views = self::pairs("SELECT DATE_FORMAT(created_at, '{$fmt}') h, COUNT(*) FROM page_views WHERE created_at >= ? GROUP BY h", [$from]);
        $clicks = self::pairs("SELECT DATE_FORMAT(x.at, '{$fmt}') h, COUNT(*) FROM (" . self::SUPPORT_ROWS . ") x WHERE x.at >= ? GROUP BY h", [$from]);
        $surveys = self::pairs("SELECT DATE_FORMAT(created_at, '{$fmt}') h, COUNT(*) FROM survey_responses WHERE created_at >= ? GROUP BY h", [$from]);
        $out = [];
        for ($i = 0; $i < 24; $i++) {
            $ts = $start + $i * 3600;
            $key = date('Y-m-d H', $ts);
            $out[] = [
                'h'       => (int) date('G', $ts),
                'views'   => (int) ($views[$key] ?? 0),
                'support' => (int) ($clicks[$key] ?? 0),
                'surveys' => (int) ($surveys[$key] ?? 0),
            ];
        }
        return $out;
    }

    private static function topCounties(int $limit = 5): array
    {
        try {
            $rows = Database::query(
                'SELECT x.county_slug AS slug, COALESCE(c.name_fa, x.county_slug) AS name, COUNT(*) AS n
                 FROM (' . self::SUPPORT_ROWS . ') x
                 LEFT JOIN counties c ON c.slug = x.county_slug AND c.part_id IS NULL
                 WHERE x.county_slug IS NOT NULL
                 GROUP BY x.county_slug, c.name_fa
                 ORDER BY n DESC, name
                 LIMIT ' . max(1, min(31, $limit))
            )->fetchAll();
        } catch (\Throwable) {
            return [];
        }
        return array_map(fn ($r) => ['name' => (string) $r['name'], 'n' => (int) $r['n']], $rows);
    }

    private static function alert(): ?array
    {
        try {
            $alerts = Alert::active();
        } catch (\Throwable) {
            return null;
        }
        if ($alerts === []) {
            return null;
        }
        usort($alerts, fn ($a, $b) => (Levels::ORDER[$b['level']] ?? 0) <=> (Levels::ORDER[$a['level']] ?? 0));
        $a = $alerts[0];
        return [
            'level'      => $a['level'],
            'levelLabel' => level_label($a['level']),
            'title'      => (string) $a['title'],
            'where'      => (string) ($a['county_name'] ?? 'کل کشور'),
            'clicks'     => SupportClick::forAlert((int) $a['id']),
            'until'      => $a['ends_at'] ? jdate('time', $a['ends_at']) : null,
            'others'     => count($alerts) - 1,
        ];
    }

    private static function saving(int $people): array
    {
        $load = 0.0;
        try {
            $load = (float) (new Snapshot())->provinceLoad()['now'];
        } catch (\Throwable) {
            $load = 0.0;
        }
        $share = $people / GridSimulator::IRAN_POPULATION;
        $mw = $load * Scenario::HOME_SHARE * Scenario::HOME_SAVING * $share;
        $watts = $mw * 1000000;
        [$value, $unit] = match (true) {
            $watts >= 1000000 => [fa_number($mw, 1), 'مگاوات'],
            $watts >= 1000    => [fa_number($watts / 1000, 1), 'کیلووات'],
            default           => [fa_number($watts), 'وات'],
        };
        return [
            'people' => $people,
            'watts'  => (int) round($watts),
            'value'  => $value,
            'unit'   => $unit,
        ];
    }

    private static function int(string $sql, array $params = []): int
    {
        try {
            return (int) Database::query($sql, $params)->fetchColumn();
        } catch (\Throwable) {
            return 0;
        }
    }

    private static function pairs(string $sql, array $params): array
    {
        try {
            return Database::query($sql, $params)->fetchAll(\PDO::FETCH_KEY_PAIR);
        } catch (\Throwable) {
            return [];
        }
    }
}
