<?php
declare(strict_types=1);

namespace App\Core\Cache;

use App\Core\Cache;

final class Tagged
{
    public function __construct(private array $tags)
    {
    }

    public function remember(string $key, int $ttl, callable $callback): mixed
    {
        return Cache::remember($this->scoped($key), $ttl, $callback);
    }

    public function flexible(string $key, int $fresh, int $stale, callable $callback): Fresh
    {
        return Cache::flexible($this->scoped($key), $fresh, $stale, $callback);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return Cache::get($this->scoped($key), $default);
    }

    public function set(string $key, mixed $value, int $ttl = 300): void
    {
        Cache::set($this->scoped($key), $value, $ttl);
    }

    public function flush(): void
    {
        foreach ($this->tags as $tag) {
            Cache::set(self::versionKey($tag), bin2hex(random_bytes(4)), 0);
        }
    }

    private function scoped(string $key): string
    {
        $versions = array_map(fn (string $tag) => $tag . '@' . $this->version($tag), $this->tags);
        return implode('|', $versions) . '|' . $key;
    }

    private function version(string $tag): string
    {
        $version = Cache::get(self::versionKey($tag));
        if (!is_string($version)) {
            $version = '0';
            Cache::set(self::versionKey($tag), $version, 0);
        }
        return $version;
    }

    private static function versionKey(string $tag): string
    {
        return 'tag-version:' . $tag;
    }
}
