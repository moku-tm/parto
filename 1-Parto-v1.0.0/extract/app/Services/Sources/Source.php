<?php
declare(strict_types=1);

namespace App\Services\Sources;

interface Source
{
    public function name(): string;

    public function freshFor(): int;

    public function staleFor(): int;

    public function fetch(): array;
}
