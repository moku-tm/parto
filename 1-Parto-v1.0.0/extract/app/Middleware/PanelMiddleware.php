<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Flash;
use App\Core\HttpException;
use App\Core\Middleware;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\Subscription;
use App\Services\Verification;

/**
 * پنل تخصصی ‎/panel‎ (نقشه، داده‌ها، هوا، شبیه‌ساز، گزارش‌ها): فقط مشاهده،
 * برای نقش‌های تخصصی با دورهٔ رایگان یا اشتراک فعال. مدیر سامانه به ‎/admin‎ و شهروند به خانه می‌رود.
 */
final class PanelMiddleware implements Middleware
{
    public function handle(Request $request, callable $next): Response
    {
        $user = Auth::user();
        if (Auth::isAdmin()) {
            if ($request->method !== 'GET' || $request->wantsJson()) {
                throw new HttpException(404);
            }
            $rest = substr($request->path, strlen('/panel'));
            return Response::redirect('/admin' . $rest);
        }
        if (!Subscription::isStaff($user)) {
            if ($request->wantsJson() || $request->method !== 'GET') {
                throw new HttpException(403, 'این بخش برای نقش‌های تخصصی است.');
            }
            Flash::add('info', 'پنل تخصصی برای مدیران برق، گاز، انرژی و ساختمان است.');
            return Response::redirect('/');
        }
        if (Verification::locked($user)) {
            return $this->deny($request, 'حساب شما تا ارسال مدارک شناسایی غیرفعال است.', '/panel/verify', 403);
        }
        if (!Subscription::status($user)['active']) {
            return $this->deny($request, 'برای دیدن پنل تخصصی، اشتراک پرتو را فعال کنید.', '/panel/subscribe', 402);
        }
        View::share('readOnly', true);
        return $next($request);
    }

    private function deny(Request $request, string $message, string $to, int $code): Response
    {
        if ($request->wantsJson()) {
            return Response::json(['ok' => false, 'error' => $message, 'redirect' => url($to)], $code);
        }
        Flash::add('info', $message);
        return Response::redirect($to);
    }
}
