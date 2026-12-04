<?php
declare(strict_types=1);

namespace App\Services;

final class GridSimulator
{
    public function __construct(
        private float $nationalPeak = Sources\IgmcGrid::FALLBACK_PEAK_MW,
        private float $referencePeak = Sources\IgmcGrid::FALLBACK_PEAK_MW,
    ) {
    }

    public const IRAN_POPULATION = 79926270;

    private const CURVE = [
        0.62, 0.58, 0.56, 0.55, 0.56, 0.60, 0.68, 0.76, 0.82, 0.85, 0.86, 0.86,
        0.85, 0.84, 0.83, 0.84, 0.88, 0.96, 1.00, 0.98, 0.93, 0.85, 0.76, 0.68,
    ];

    public function nationalCurve(int $hour): float
    {
        return self::CURVE[(($hour % 24) + 24) % 24];
    }

    public function populationShare(array $county): float
    {
        return (int) $county['population'] / self::IRAN_POPULATION;
    }

    public function temperatureFactor(float $temp): float
    {
        return 1 + 0.018 * max(0, $temp - 22) + 0.006 * max(0, 12 - $temp);
    }

    public function countyLoad(array $county, int $ts, float $temp): float
    {
        $hour = (int) date('G', $ts);
        $load = $this->nationalPeak * $this->nationalCurve($hour) * $this->populationShare($county)
            * $this->temperatureFactor($temp) * (1 + 0.03 * $this->noise($county, $ts));
        return round($load, 1);
    }

    public function countyCapacity(array $county): float
    {
        $margin = 1.02 + 0.16 * (($this->hash($county['slug'] . 'cap') % 100) / 100);
        return round(max($this->referencePeak, $this->nationalPeak) * $this->populationShare($county) * $margin, 1);
    }

    public function gasPressure(array $county, int $ts, float $temp): float
    {
        $hour = (int) date('G', $ts);
        $index = 94 - 2.6 * max(0, 8 - $temp) - 8 * max(0, $this->nationalCurve($hour) - 0.85) / 0.15
            + 2 * $this->noise($county, $ts + 7);
        return round(max(0, min(100, $index)), 1);
    }

    public function demoTemperature(array $county, int $ts): float
    {
        $base = 19 - 0.9 * ((float) ($county['lat'] ?? 32) - 25) + 11 * cos(((int) date('n', $ts) - 7) / 6 * M_PI);
        $hour = (int) date('G', $ts);
        $diurnal = 5 * sin(($hour - 9) / 24 * 2 * M_PI);
        return round($base + $diurnal + $this->noise($county, $ts), 1);
    }

    public function demoAqi(array $county, int $ts): int
    {
        $base = 60 + ($this->hash($county['slug'] . 'aqi') % 60);
        return (int) max(10, round($base + 12 * $this->noise($county, $ts + 13)));
    }

    private function noise(array $county, int $ts): float
    {
        return (($this->hash($county['slug'] . date('YmdH', $ts)) % 2001) - 1000) / 1000;
    }

    private function hash(string $s): int
    {
        return (int) sprintf('%u', crc32($s));
    }
}
