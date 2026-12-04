<?php
declare(strict_types=1);

namespace App\Core\Cache;

interface Store
{
    public function read(string $key): ?array;

    public function write(string $key, array $entry, int $lifetime): void;

    public function delete(string $key): void;

    public function flush(): void;

    public function acquire(string $key, int $seconds): bool;

    public function release(string $key): void;
}
