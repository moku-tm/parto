<?php
declare(strict_types=1);

namespace App\Core;

final class RateLimiter
{
    public static function tooMany(string $key, int $max, int $window): bool
    {
        return count(self::hits($key, $window)) >= $max;
    }

    public static function hit(string $key, int $window): void
    {
        $hits = self::hits($key, $window);
        $hits[] = time();
        Cache::set('rl:' . $key, $hits, $window);
    }

    public static function availableIn(string $key, int $window): int
    {
        $hits = self::hits($key, $window);
        return $hits ? max(0, min($hits) + $window - time()) : 0;
    }

    public static function clear(string $key): void
    {
        Cache::forget('rl:' . $key);
    }

    private static function hits(string $key, int $window): array
    {
        $now = time();
        $hits = Cache::get('rl:' . $key, []);
        return array_values(array_filter(is_array($hits) ? $hits : [], fn ($t) => $t > $now - $window));
    }
}
