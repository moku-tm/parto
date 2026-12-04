<?php

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Request;
use App\Core\View;

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return Config::get($key, $default);
    }
}

if (!function_exists('url')) {
    function url(string $path = '/'): string
    {
        return Request::basePath() . '/' . ltrim($path, '/');
    }
}

if (!function_exists('site_origin')) {
    function site_origin(): string
    {
        $configured = rtrim((string) \App\Core\Config::get('app.url', ''), '/');
        if ($configured !== '' && preg_match('#^https?://#i', $configured)) {
            return (string) preg_replace('#^(https?://[^/]+).*$#i', '$1', $configured);
        }
        $host = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        return (Request::isHttps() ? 'https://' : 'http://') . $host;
    }
}

if (!function_exists('absolute_url')) {
    function absolute_url(string $path = '/'): string
    {
        return site_origin() . url($path);
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        $path = ltrim($path, '/');
        $file = BASE_PATH . '/assets/' . $path;
        $version = is_file($file) ? '?v=' . filemtime($file) : '';
        return url('assets/' . $path) . $version;
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return Csrf::field();
    }
}

if (!function_exists('old')) {
    function old(string $key, string $default = ''): string
    {
        return Flash::old($key, $default);
    }
}

if (!function_exists('partial')) {
    function partial(string $name, array $data = []): string
    {
        return View::partial($name, $data);
    }
}

if (!function_exists('fa_digits')) {
    function fa_digits(mixed $value): string
    {
        return str_replace(
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
            ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
            (string) $value
        );
    }
}

if (!function_exists('en_digits')) {
    function en_digits(string $value): string
    {
        return str_replace(
            ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            $value
        );
    }
}

if (!function_exists('fa_number')) {
    function fa_number(int|float $value, int $decimals = 0): string
    {
        return fa_digits(number_format($value, $decimals, '٫', '٬'));
    }
}

if (!function_exists('session_hash')) {
    function session_hash(): string
    {
        $anon = \App\Core\Session::get('_anon');
        if (!is_string($anon)) {
            $anon = bin2hex(random_bytes(16));
            \App\Core\Session::set('_anon', $anon);
        }
        return hash_hmac('sha256', $anon, (string) (config('app.key') ?: 'parto'));
    }
}

if (!function_exists('visitor_hash')) {
    function visitor_hash(): string
    {
        $vid = $_COOKIE['parto_vid'] ?? '';
        if (!is_string($vid) || !preg_match('/^[a-f0-9]{32}$/', $vid)) {
            $vid = bin2hex(random_bytes(16));
            $_COOKIE['parto_vid'] = $vid;
            if (!headers_sent()) {
                setcookie('parto_vid', $vid, [
                    'expires'  => time() + 400 * 86400,
                    'path'     => \App\Core\Request::basePath() ?: '/',
                    'secure'   => \App\Core\Request::isHttps(),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }
        }
        return hash('sha256', $vid . (string) (config('app.key') ?: 'parto'));
    }
}

require __DIR__ . '/jalali.php';
require __DIR__ . '/ui.php';
require __DIR__ . '/components.php';

if (!function_exists('can_edit')) {
    /** فقط مدیر سامانه ویرایش می‌کند؛ نقش‌های تخصصی پنل را فقط می‌بینند */
    function can_edit(): bool
    {
        return \App\Core\Auth::isAdmin();
    }
}

if (!function_exists('panel_path')) {
    /** پیشوند پنل: مدیر سامانه ‎/admin‎، نقش‌های تخصصی ‎/panel‎ (هیچ‌وقت به ‎/admin‎ نمی‌روند) */
    function panel_path(string $path = ''): string
    {
        return (\App\Core\Auth::isAdmin() ? '/admin' : '/panel') . $path;
    }
}

if (!function_exists('panel_url')) {
    function panel_url(string $path = ''): string
    {
        return url(panel_path($path));
    }
}
