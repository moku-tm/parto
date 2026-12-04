<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Flash;
use App\Core\HttpException;
use App\Core\Middleware;
use App\Core\Request;
use App\Core\Response;
use App\Services\Subscription;

/** اتاق فرمان فقط برای مدیر سامانه؛ نقش‌های تخصصی به پنل خودشان و شهروند به خانه می‌روند */
final class AdminMiddleware implements Middleware
{
    public function handle(Request $request, callable $next): Response
    {
        if (Auth::isAdmin()) {
            return $next($request);
        }
        if ($request->wantsJson() || $request->method !== 'GET') {
            throw new HttpException(403, 'این بخش فقط برای مدیر سامانه است.');
        }
        if (Subscription::isStaff(Auth::user())) {
            return Response::redirect('/panel');
        }
        Flash::add('info', 'این بخش فقط برای مدیر سامانه است.');
        return Response::redirect('/');
    }
}
