<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Middleware;
use App\Core\Request;
use App\Core\Response;

final class CsrfMiddleware implements Middleware
{
    public function handle(Request $request, callable $next): Response
    {
        if ($request->isPost()) {
            $token = $request->input('_token') ?? $request->header('X-CSRF-Token');
            if (!Csrf::verify(is_string($token) ? $token : null)) {
                throw new HttpException(419);
            }
        }
        return $next($request);
    }
}
