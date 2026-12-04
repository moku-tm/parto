<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Middleware;
use App\Core\Request;
use App\Core\Response;

final class GuestMiddleware implements Middleware
{
    public function handle(Request $request, callable $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();
            return Response::redirect(match (true) {
                Auth::isAdmin()                                => '/admin',
                \App\Services\Subscription::isStaff($user)    => '/panel',
                default                                        => '/',
            });
        }
        return $next($request);
    }
}
