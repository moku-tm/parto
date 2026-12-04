<?php
declare(strict_types=1);

namespace App\Core;

final class ErrorHandler
{
    private static bool $debug = false;
    private static ?Request $request = null;

    public static function register(bool $debug): void
    {
        self::$debug = $debug;
        error_reporting(E_ALL);
        ini_set('display_errors', $debug ? '1' : '0');
        ini_set('log_errors', '1');

        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    public static function setRequest(Request $request): void
    {
        self::$request = $request;
    }

    public static function handleError(int $level, string $message, string $file = '', int $line = 0): bool
    {
        if (!(error_reporting() & $level)) {
            return false;
        }
        throw new \ErrorException($message, 0, $level, $file, $line);
    }

    public static function handleException(\Throwable $e): void
    {
        self::render($e)->send();
    }

    public static function handleShutdown(): void
    {
        $err = error_get_last();
        if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            self::handleException(new \ErrorException($err['message'], 0, $err['type'], $err['file'], $err['line']));
        }
    }

    public static function render(\Throwable $e): Response
    {
        $status = $e instanceof HttpException ? $e->getStatus() : 500;

        if ($status >= 500) {
            Logger::error(get_class($e) . ': ' . $e->getMessage(), [
                'file' => $e->getFile() . ':' . $e->getLine(),
                'path' => self::$request?->path,
            ]);
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $message = $e instanceof HttpException && $e->getMessage() !== ''
            ? $e->getMessage()
            : self::defaultMessage($status);
        if ($e instanceof \PDOException) {
            $message = 'اتصال به پایگاه داده برقرار نشد یا پرس‌وجو خطا داد. جزئیات در لاگ سرور ثبت شد.';
        }

        if (PHP_SAPI === 'cli' && !self::$request) {
            fwrite(STDERR, "[{$status}] " . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL);
            return new Response('', $status);
        }

        if (self::$request?->wantsJson()) {
            $payload = ['ok' => false, 'status' => $status, 'error' => $message];
            if (self::$debug && $status >= 500) {
                $payload['debug'] = $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine();
            }
            return Response::json($payload, $status);
        }

        try {
            $html = View::partial('error', [
                'status'  => $status,
                'message' => $message,
                'debug'   => self::$debug && $status >= 500 ? (string) $e : null,
            ]);
        } catch (\Throwable) {
            $html = '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
                . '<title>خطا · پرتو</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:#F2F3F6;color:#0F1F30;'
                . 'font-family:"Dastkhat Round",Vazirmatn,Tahoma,sans-serif;line-height:1.9}main{max-width:420px;width:100%;text-align:center;padding:32px 24px;'
                . 'border-radius:28px;background:#fff;box-shadow:0 1px 2px rgba(15,31,48,.06),0 8px 24px rgba(15,31,48,.06)}b{display:block;font-size:56px;line-height:1;color:#0F1F5C}'
                . 'a{display:inline-block;margin-top:16px;padding:10px 22px;border-radius:999px;background:#0F1F5C;color:#fff;text-decoration:none}</style></head><body><main><b>'
                . $status . '</b><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p><a href="/">بازگشت به خانه</a></main></body></html>';
        }
        return Response::html($html, $status);
    }

    private static function defaultMessage(int $status): string
    {
        return match ($status) {
            403     => 'شما اجازهٔ دسترسی به این بخش را ندارید.',
            404     => 'نشانی را بررسی کنید یا به صفحهٔ اصلی برگردید.',
            405     => 'این نوع درخواست برای این نشانی پذیرفته نمی‌شود.',
            419     => 'صفحه را تازه کنید و دوباره تلاش کنید.',
            429     => 'تعداد تلاش‌ها زیاد بود. چند دقیقهٔ دیگر دوباره امتحان کنید.',
            503     => 'چند دقیقهٔ دیگر دوباره سر بزنید.',
            default => 'چند لحظهٔ دیگر دوباره تلاش کنید. اگر تکرار شد، به پشتیبانی خبر دهید.',
        };
    }
}
