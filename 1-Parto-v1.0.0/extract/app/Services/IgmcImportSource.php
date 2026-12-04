<?php
declare(strict_types=1);

namespace App\Services;

final class IgmcImportSource implements DataSource
{
    public function name(): string
    {
        return 'igmc';
    }

    public function gridReadings(array $county, \DateTimeInterface $from, \DateTimeInterface $to): array
    {
        return [];
    }

    public function gasReadings(array $county, \DateTimeInterface $from, \DateTimeInterface $to): array
    {
        return [];
    }
}
