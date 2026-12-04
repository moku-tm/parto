<?php
declare(strict_types=1);

namespace App\Services\Sources;

use App\Models\NationalPeak;

final class IgmcGrid implements Source
{
    public const FALLBACK_PEAK_MW = 42949;

    public function name(): string
    {
        return 'igmc-grid';
    }

    public function freshFor(): int
    {
        return 600;
    }

    public function staleFor(): int
    {
        return 86400;
    }

    public function fetch(): array
    {
        $recent = NationalPeak::recent(30);
        $latest = $recent[0] ?? null;
        $peaks = array_map(fn ($row) => (float) $row['peak_mw'], $recent);
        return [
            'real'      => $latest !== null,
            'date'      => $latest['day'] ?? null,
            'peak_mw'   => $latest ? (float) $latest['peak_mw'] : self::FALLBACK_PEAK_MW,
            'peak_time' => $latest['peak_time'] ?? null,
            'reference' => $peaks ? max($peaks) : self::FALLBACK_PEAK_MW,
            'history'   => array_reverse(array_map(fn ($row) => ['day' => $row['day'], 'peak' => (float) $row['peak_mw']], $recent)),
        ];
    }
}
