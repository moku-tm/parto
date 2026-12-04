<?php
declare(strict_types=1);

namespace App\Core\Cache;

final class FileStore implements Store
{
    private array $handles = [];

    public function __construct(private string $directory)
    {
        $this->directory = rtrim($directory, '/');
        if (!is_dir($this->directory)) {
            @mkdir($this->directory, 0775, true);
        }
    }

    public function read(string $key): ?array
    {
        $file = $this->path($key);
        if (!is_file($file)) {
            return null;
        }
        $raw = @file_get_contents($file);
        $entry = $raw === false ? false : @unserialize($raw, ['allowed_classes' => false]);
        if (!is_array($entry)) {
            return null;
        }
        if (($entry['until'] ?? 0) !== 0 && $entry['until'] < time()) {
            @unlink($file);
            return null;
        }
        return $entry;
    }

    public function write(string $key, array $entry, int $lifetime): void
    {
        $entry['until'] = $lifetime > 0 ? time() + $lifetime : 0;
        $file = $this->path($key);
        $temporary = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($temporary, serialize($entry), LOCK_EX) !== false) {
            @rename($temporary, $file);
        }
    }

    public function delete(string $key): void
    {
        @unlink($this->path($key));
    }

    public function flush(): void
    {
        foreach (glob($this->directory . '/*.cache') ?: [] as $file) {
            @unlink($file);
        }
    }

    public function acquire(string $key, int $seconds): bool
    {
        $handle = @fopen($this->directory . '/' . sha1($key) . '.lock', 'c');
        if ($handle === false) {
            return true;
        }
        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);
            return false;
        }
        $this->handles[$key] = $handle;
        return true;
    }

    public function release(string $key): void
    {
        if (!isset($this->handles[$key])) {
            return;
        }
        flock($this->handles[$key], LOCK_UN);
        fclose($this->handles[$key]);
        unset($this->handles[$key]);
    }

    private function path(string $key): string
    {
        return $this->directory . '/' . sha1($key) . '.cache';
    }
}
