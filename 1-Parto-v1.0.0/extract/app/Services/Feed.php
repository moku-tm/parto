<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Cache;
use App\Core\Cache\Fresh;
use App\Services\Sources\Source;

final class Feed
{
    private static array $memo = [];

    public static function read(Source $source): Fresh
    {
        $name = $source->name();
        if (!isset(self::$memo[$name])) {
            self::$memo[$name] = Cache::tags('source:' . $name)->flexible(
                'feed',
                $source->freshFor(),
                $source->staleFor(),
                fn () => $source->fetch()
            );
        }
        return self::$memo[$name];
    }

    public static function refresh(Source $source): Fresh
    {
        $fresh = Cache::tags('source:' . $source->name())->flexible(
            'feed',
            0,
            $source->freshFor() + $source->staleFor(),
            fn () => $source->fetch()
        );
        self::$memo[$source->name()] = $fresh;
        return $fresh;
    }

    public static function forget(string $name): void
    {
        Cache::tags('source:' . $name)->flush();
        unset(self::$memo[$name]);
    }
}
