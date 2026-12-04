<?php
declare(strict_types=1);

namespace App\Services;

interface DataSource
{
    public function name(): string;

    public function gridReadings(array $county, \DateTimeInterface $from, \DateTimeInterface $to): array;

    public function gasReadings(array $county, \DateTimeInterface $from, \DateTimeInterface $to): array;
}
