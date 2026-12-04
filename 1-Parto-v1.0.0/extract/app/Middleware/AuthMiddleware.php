<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Flash;
use App\Core\Middleware;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class AuthMiddleware implements Middleware
{
    public function handle(Request $request, callable $next): Response
    {
        if (Auth::check()) {
            return $next($request);
        }
        if ($request->wantsJson()) {
            return Response::json(['ok' => false, 'error' => 'ابتدا وارد شوید.'], 401);
        }
        if ($request->method === 'GET') {
            Session::set('intended', $request->path);
        }
        Flash::add('info', 'برای ادامه وارد حساب خود شوید.');
        return Response::redirect('/login');
    }
}
