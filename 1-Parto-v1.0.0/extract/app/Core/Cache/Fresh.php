<?php
declare(strict_types=1);

namespace App\Core\Cache;

final class Fresh
{
    public function __construct(
        public readonly mixed $value,
        public readonly int $storedAt,
        public readonly bool $stale,
        public readonly bool $missing = false,
    ) {
    }

    public static function none(): self
    {
        return new self(null, 0, true, true);
    }

    public function age(): int
    {
        return $this->storedAt > 0 ? max(0, time() - $this->storedAt) : PHP_INT_MAX;
    }
}
