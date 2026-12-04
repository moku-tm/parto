<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\County;
use App\Models\PageView;
use App\Models\SurveyResponse;

final class Report
{
    public static function build(DateRange $range, Snapshot $snap, ?int $now = null): array
    {
        $now ??= time();
        $counties = $snap->counties($now);
        return [
            'range'     => $range,
            'generated' => $now,
            'grid'      => self::grid($range, $snap, $counties),
            'people'    => self::people($range),
            'counties'  => $counties,
        ];
    }

    public static function countyRows(array $counties, array $supportBySlug): array
    {
        $rows = [];
        foreach ($counties as $c) {
            $rows[] = [
                'name'       => $c['name'],
                'load'       => (int) round($c['load']),
                'capacity'   => (int) round($c['capacity']),
                'ratio'      => (float) $c['ratio'],
                'elec_level' => $c['elec_level'],
                'gas'        => (int) round($c['gas']),
                'gas_level'  => $c['gas_level'],
                'temp'       => round((float) $c['temp'], 1),
                'temp_real'  => empty($c['temp_demo']),
                'aqi'        => (int) $c['aqi'],
                'aqi_real'   => empty($c['aqi_demo']),
                'support'    => (int) ($supportBySlug[$c['slug']] ?? 0),
            ];
        }
        usort($rows, fn ($a, $b) => $b['ratio'] <=> $a['ratio']);
        return $rows;
    }

    private static function grid(DateRange $range, Snapshot $snap, array $counties): array
    {
        $peaks = self::rows(
            'SELECT day, peak_mw, peak_time, source FROM national_peaks WHERE day BETWEEN ? AND ? ORDER BY peak_mw DESC, day DESC',
            [$range->from, $range->to]
        );
        $latest = $peaks === [] ? (self::rows('SELECT day, peak_mw, peak_time, source FROM national_peaks ORDER BY day DESC LIMIT 1')[0] ?? null) : null;

        $byRatio = $counties;
        usort($byRatio, fn ($a, $b) => $b['ratio'] <=> $a['ratio']);
        $byGas = $counties;
        usort($byGas, fn ($a, $b) => $a['gas'] <=> $b['gas']);
        $byTemp = $counties;
        usort($byTemp, fn ($a, $b) => $b['temp'] <=> $a['temp']);
        $byAir = $counties;
        usort($byAir, fn ($a, $b) => $b['aqi'] <=> $a['aqi']);

        $levels = array_fill_keys(array_keys(Levels::ORDER), 0);
        foreach ($counties as $c) {
            $levels[$c['level']] = ($levels[$c['level']] ?? 0) + 1;
        }
        $state = $snap->provinceState($counties);
        $worst = 'green';
        foreach ($levels as $level => $count) {
            if ($count > 0) {
                $worst = Levels::worst($worst, $level);
            }
        }

        return [
            'peak'       => $peaks[0] ?? null,
            'peakDays'   => count($peaks),
            'latestPeak' => $latest,
            'state'      => $state,
            'worst'      => $counties === [] ? 'green' : $worst,
            'levels'     => $levels,
            'topElec'    => array_slice($byRatio, 0, 3),
            'lowGas'     => array_slice($byGas, 0, 3),
            'hottest'    => $byTemp[0] ?? null,
            'coldest'    => $byTemp === [] ? null : $byTemp[count($byTemp) - 1],
            'worstAir'   => $byAir[0] ?? null,
            'sources'    => $snap->sources(),
            'empty'      => $counties === [],
        ];
    }

    private static function people(DateRange $range): array
    {
        $start = $range->start();
        $end = $range->end();
        $names = array_column(County::allCached(), 'name_fa', 'slug');
        $bySlug = LiveStats::supportByCountyBetween($start, $end);
        arsort($bySlug);
        $surveys = self::safeInt(fn () => SurveyResponse::total($range->from, $range->to));

        $breakdown = [];
        foreach (SurveyForm::questions() as $question) {
            if (!in_array($question['type'], ['choice', 'scale'], true)) {
                continue;
            }
            $counts = self::safeArr(fn () => SurveyResponse::distribution($question['name'], $range->from, $range->to));
            $options = $question['type'] === 'choice'
                ? $question['options']
                : array_combine(range($question['min'], $question['max']), array_map('fa_digits', range($question['min'], $question['max'])));
            $items = [];
            foreach ($options as $value => $label) {
                $n = (int) ($counts[$value] ?? 0);
                $items[] = ['label' => $label, 'value' => $n, 'pct' => $surveys > 0 ? round($n / $surveys * 100) : 0];
            }
            $breakdown[] = ['title' => $question['title'], 'name' => $question['name'], 'items' => $items];
        }

        $alerts = self::rows(
            'SELECT a.id, a.level, a.title, a.starts_at, a.ends_at, c.name_fa AS county_name,
                    (SELECT COUNT(*) FROM support_clicks s WHERE s.alert_id = a.id) AS clicks
             FROM alerts a
             LEFT JOIN counties c ON c.id = a.county_id AND c.part_id IS NULL
             WHERE a.starts_at <= ? AND (a.ends_at IS NULL OR a.ends_at >= ?)
             ORDER BY a.starts_at DESC
             LIMIT 50',
            [$end, $start]
        );

        return [
            'visitors'  => self::safeInt(fn () => PageView::uniqueBetween($range)),
            'views'     => self::safeInt(fn () => PageView::viewsBetween($range)),
            'support'   => LiveStats::supportBetween($start, $end),
            'byCounty'  => array_map(fn ($slug, $n) => ['label' => $names[$slug] ?? $slug, 'value' => (int) $n], array_keys(array_slice($bySlug, 0, 5, true)), array_slice($bySlug, 0, 5, true)),
            'bySlug'    => $bySlug,
            'surveys'   => $surveys,
            'recommend' => round(self::safeFloat(fn () => SurveyResponse::averageRecommend($range->from, $range->to)), 1),
            'breakdown' => $breakdown,
            'alerts'    => array_map(fn ($a) => [
                'level'  => $a['level'],
                'title'  => (string) $a['title'],
                'where'  => (string) ($a['county_name'] ?? 'کل کشور'),
                'start'  => $a['starts_at'],
                'end'    => $a['ends_at'],
                'clicks' => (int) $a['clicks'],
            ], $alerts),
        ];
    }

    private static function rows(string $sql, array $params = []): array
    {
        try {
            return Database::query($sql, $params)->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    private static function safeInt(callable $fn): int
    {
        try {
            return (int) $fn();
        } catch (\Throwable) {
            return 0;
        }
    }

    private static function safeFloat(callable $fn): float
    {
        try {
            return (float) $fn();
        } catch (\Throwable) {
            return 0.0;
        }
    }

    private static function safeArr(callable $fn): array
    {
        try {
            return (array) $fn();
        } catch (\Throwable) {
            return [];
        }
    }
}
