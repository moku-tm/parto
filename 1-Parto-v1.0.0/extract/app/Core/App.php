<?php
declare(strict_types=1);

namespace App\Core;

use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;

final class App
{
    private Router $router;

    public function __construct(private string $basePath)
    {
        self::boot($basePath);
        $this->router = new Router();
        $this->router->aliasMiddleware('csrf', CsrfMiddleware::class);
        $this->router->aliasMiddleware('auth', AuthMiddleware::class);
        $this->router->aliasMiddleware('admin', AdminMiddleware::class);
        $this->router->aliasMiddleware('guest', GuestMiddleware::class);
        $this->router->aliasMiddleware('panel', \App\Middleware\PanelMiddleware::class);
    }

    public static function boot(string $basePath): void
    {
        Config::load($basePath);
        Logger::setPath((string) Config::get('log.path', $basePath . '/storage/logs'));
        ErrorHandler::register((bool) Config::get('app.debug', false));
        date_default_timezone_set((string) Config::get('app.timezone', 'Asia/Tehran'));
        mb_internal_encoding('UTF-8');
        View::setBasePath($basePath);
    }

    public static function version(): string
    {
        $file = BASE_PATH . '/VERSION';
        return is_file($file) ? trim((string) file_get_contents($file)) : '0';
    }

    public function run(): void
    {
        $request = Request::capture();
        ErrorHandler::setRequest($request);

        try {
            $response = $this->handle($request);
        } catch (\Throwable $e) {
            $response = ErrorHandler::render($e);
        }
        $response->send();
    }

    private function handle(Request $request): Response
    {
        $installer = $this->basePath . '/_tools/install.php';

        if ($request->path === '/install') {
            if (!is_file($installer)) {
                throw new HttpException(404);
            }
            Session::start();
            Flash::boot();
            $handler = require $installer;
            return $handler($request);
        }

        if (!Config::hasLocal()) {
            if (is_file($installer) && !$request->wantsJson()) {
                return Response::redirect('/install');
            }
            return $this->setupPage($request, 'config');
        }

        Session::start();
        Flash::boot();

        if (!Migrator::isInstalled()) {
            return $this->setupPage($request, 'install', is_file($installer));
        }

        Migrator::autoMigrate();

        if ($blocked = $this->verificationGate($request)) {
            return $blocked;
        }

        $router = $this->router;
        require $this->basePath . '/app/routes.php';
        ModuleLoader::load($this->basePath . '/modules', $router);
        View::share('moduleMenu', ModuleLoader::menu());

        return $router->dispatch($request);
    }

    /** نقش تخصصی بدون مدرک پس از ۲۴ ساعت: فقط صفحهٔ ارسال مدارک و خروج باز است */
    private function verificationGate(Request $request): ?Response
    {
        try {
            if (!\App\Services\Verification::locked(Auth::user())) {
                return null;
            }
        } catch (\Throwable) {
            return null;
        }
        $path = $request->path;
        $open = ['/panel/verify', '/verify', '/logout', '/sw.js', '/favicon.ico', '/offline', '/robots.txt', '/api/ping'];
        if (in_array($path, $open, true)) {
            return null;
        }
        if ($request->wantsJson()) {
            return Response::json(['ok' => false, 'error' => 'حساب شما تا ارسال مدارک شناسایی غیرفعال است.', 'redirect' => url('/panel/verify')], 403);
        }
        return Response::redirect('/panel/verify');
    }

    private function setupPage(Request $request, string $stage, bool $installerExists = false): Response
    {
        if ($request->wantsJson()) {
            return Response::json(['ok' => false, 'error' => 'پرتو هنوز راه‌اندازی نشده است.'], 503);
        }
        $html = View::partial('setup', ['stage' => $stage, 'installerExists' => $installerExists]);
        return Response::html($html, 503);
    }
}
