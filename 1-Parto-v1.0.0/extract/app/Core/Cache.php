<?php
declare(strict_types=1);

namespace App\Core;

use App\Core\Cache\ApcuStore;
use App\Core\Cache\FileStore;
use App\Core\Cache\Fresh;
use App\Core\Cache\Store;
use App\Core\Cache\Tagged;

final class Cache
{
    private const LOCK_WAIT_STEPS = 30;
    private const LOCK_WAIT_MICROSECONDS = 100000;
    private const COOLDOWN_SECONDS = 120;

    private static ?Store $store = null;

    public static function store(): Store
    {
        if (self::$store === null) {
            self::$store = self::makeStore();
        }
        return self::$store;
    }

    public static function useStore(Store $store): void
    {
        self::$store = $store;
    }

    public static function driver(): string
    {
        return self::store() instanceof ApcuStore ? 'apcu' : 'file';
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $entry = self::store()->read($key);
        return $entry === null ? $default : $entry['value'];
    }

    public static function set(string $key, mixed $value, int $ttl = 300): void
    {
        self::store()->write($key, ['value' => $value, 'at' => time()], $ttl);
    }

    public static function forget(string $key): void
    {
        self::store()->delete($key);
    }

    public static function clear(): void
    {
        self::store()->flush();
    }

    public static function tags(string ...$tags): Tagged
    {
        return new Tagged($tags);
    }

    public static function remember(string $key, int $ttl, callable $callback): mixed
    {
        $entry = self::store()->read($key);
        if ($entry !== null) {
            return $entry['value'];
        }
        if (!self::store()->acquire($key, 30)) {
            $entry = self::waitFor($key);
            if ($entry !== null) {
                return $entry['value'];
            }
        }
        try {
            $value = $callback();
            self::set($key, $value, $ttl);
            return $value;
        } finally {
            self::store()->release($key);
        }
    }

    public static function flexible(string $key, int $fresh, int $stale, callable $callback): Fresh
    {
        $entry = self::store()->read($key);
        $age = $entry === null ? PHP_INT_MAX : time() - (int) ($entry['at'] ?? 0);
        if ($entry !== null && $age < $fresh) {
            return new Fresh($entry['value'], (int) $entry['at'], false);
        }
        if (self::store()->read('cooldown:' . $key) !== null) {
            return $entry === null ? Fresh::none() : new Fresh($entry['value'], (int) $entry['at'], true);
        }
        if (!self::store()->acquire($key, 30)) {
            if ($entry !== null) {
                return new Fresh($entry['value'], (int) $entry['at'], true);
            }
            $entry = self::waitFor($key);
            return $entry === null ? Fresh::none() : new Fresh($entry['value'], (int) $entry['at'], false);
        }
        try {
            $value = $callback();
            $now = time();
            self::store()->write($key, ['value' => $value, 'at' => $now], $fresh + $stale);
            return new Fresh($value, $now, false);
        } catch (\Throwable $e) {
            Logger::warning('Cache refresh failed for ' . $key . ': ' . $e->getMessage());
            self::store()->write('cooldown:' . $key, ['value' => true, 'at' => time()], self::COOLDOWN_SECONDS);
            if ($entry !== null) {
                self::store()->write($key, $entry, $stale);
                return new Fresh($entry['value'], (int) $entry['at'], true);
            }
            return Fresh::none();
        } finally {
            self::store()->release($key);
        }
    }

    private static function waitFor(string $key): ?array
    {
        for ($step = 0; $step < self::LOCK_WAIT_STEPS; $step++) {
            usleep(self::LOCK_WAIT_MICROSECONDS);
            $entry = self::store()->read($key);
            if ($entry !== null) {
                return $entry;
            }
        }
        return null;
    }

    private static function makeStore(): Store
    {
        $driver = (string) Config::get('cache.driver', 'auto');
        if ($driver !== 'file' && ApcuStore::available()) {
            return new ApcuStore('parto:' . substr(sha1(BASE_PATH), 0, 8) . ':');
        }
        return new FileStore((string) Config::get('cache.path', dirname(__DIR__, 2) . '/storage/cache'));
    }
}
