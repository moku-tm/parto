<?php
declare(strict_types=1);

namespace App\Core\Cache;

final class ApcuStore implements Store
{
    public function __construct(private string $prefix)
    {
    }

    public static function available(): bool
    {
        return function_exists('apcu_enabled') && apcu_enabled();
    }

    public function read(string $key): ?array
    {
        $success = false;
        $entry = apcu_fetch($this->prefix . $key, $success);
        return $success && is_array($entry) ? $entry : null;
    }

    public function write(string $key, array $entry, int $lifetime): void
    {
        $entry['until'] = $lifetime > 0 ? time() + $lifetime : 0;
        apcu_store($this->prefix . $key, $entry, max(0, $lifetime));
    }

    public function delete(string $key): void
    {
        apcu_delete($this->prefix . $key);
    }

    public function flush(): void
    {
        if (class_exists(\APCUIterator::class)) {
            apcu_delete(new \APCUIterator('/^' . preg_quote($this->prefix, '/') . '/'));
        }
    }

    public function acquire(string $key, int $seconds): bool
    {
        return apcu_add($this->prefix . 'lock:' . $key, 1, $seconds);
    }

    public function release(string $key): void
    {
        apcu_delete($this->prefix . 'lock:' . $key);
    }
}
