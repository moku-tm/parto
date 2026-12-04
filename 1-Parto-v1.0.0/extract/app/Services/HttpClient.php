<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;

final class HttpClient
{
    private const CONNECT_TIMEOUT = 4;
    private const RETRY_PAUSE_MICROSECONDS = 300000;

    public static function getJson(string $url, ?int $timeout = null, ?int $retries = null, array $headers = []): array
    {
        $background = PHP_SAPI === 'cli';
        $timeout ??= $background ? 12 : 5;
        $retries ??= $background ? 2 : 0;
        $attempt = 0;
        while (true) {
            $attempt++;
            $started = microtime(true);
            try {
                $data = self::decode(self::request($url, $timeout, $headers), $url);
                Logger::info(sprintf('http ok %s in %.2fs', self::host($url), microtime(true) - $started));
                return $data;
            } catch (\RuntimeException $e) {
                Logger::warning(sprintf('http fail %s attempt %d: %s', self::host($url), $attempt, $e->getMessage()));
                if ($attempt > $retries) {
                    throw $e;
                }
                usleep(self::RETRY_PAUSE_MICROSECONDS * $attempt);
            }
        }
    }

    public static function postJson(string $url, array $payload, int $timeout = 20, array $headers = []): array
    {
        $started = microtime(true);
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $headers = array_merge(['Accept: application/json', 'Content-Type: application/json'], $headers);
        if (!function_exists('curl_init')) {
            $context = stream_context_create(['http' => [
                'method'        => 'POST',
                'timeout'       => $timeout,
                'header'        => implode("\r\n", $headers) . "\r\n",
                'content'       => $body,
                'ignore_errors' => true,
            ]]);
            $raw = @file_get_contents($url, false, $context);
            if ($raw === false) {
                Logger::warning('http post fail ' . self::host($url));
                throw new \RuntimeException('HTTP request failed');
            }
            return self::decode($raw, $url);
        }
        $handle = curl_init($url);
        curl_setopt_array($handle, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT,
            CURLOPT_ENCODING       => '',
            CURLOPT_USERAGENT      => 'Parto/' . self::version(),
            CURLOPT_HTTPHEADER     => $headers,
        ]);
        $raw = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $error = curl_error($handle);
        curl_close($handle);
        if ($raw === false || $status >= 400) {
            Logger::warning(sprintf('http post fail %s status %d %s', self::host($url), $status, $error));
            throw new \RuntimeException("HTTP {$status} {$error}");
        }
        Logger::info(sprintf('http post ok %s in %.2fs', self::host($url), microtime(true) - $started));
        return self::decode((string) $raw, $url);
    }

    private static function request(string $url, int $timeout, array $headers): string
    {
        $headers = array_merge(['Accept: application/json'], $headers);
        if (function_exists('curl_init')) {
            $handle = curl_init($url);
            curl_setopt_array($handle, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => $timeout,
                CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT,
                CURLOPT_ENCODING       => '',
                CURLOPT_USERAGENT      => 'Parto/' . self::version(),
                CURLOPT_HTTPHEADER     => $headers,
            ]);
            $body = curl_exec($handle);
            $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
            $error = curl_error($handle);
            curl_close($handle);
            if ($body === false || $status >= 400) {
                throw new \RuntimeException("HTTP {$status} {$error}");
            }
            return (string) $body;
        }
        $context = stream_context_create(['http' => ['timeout' => $timeout, 'header' => implode("\r\n", $headers) . "\r\n"]]);
        $body = @file_get_contents($url, false, $context);
        if ($body === false) {
            throw new \RuntimeException('HTTP request failed');
        }
        return $body;
    }

    private static function decode(string $body, string $url): array
    {
        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new \RuntimeException('Invalid JSON from ' . self::host($url));
        }
        return $data;
    }

    private static function host(string $url): string
    {
        return (string) parse_url($url, PHP_URL_HOST);
    }

    private static function version(): string
    {
        return defined('BASE_PATH') && is_file(BASE_PATH . '/VERSION') ? trim((string) file_get_contents(BASE_PATH . '/VERSION')) : '0';
    }
}
