<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];
    private array $groupStack = [];
    private array $aliases = [];

    public function aliasMiddleware(string $alias, string $class): void
    {
        $this->aliases[$alias] = $class;
    }

    public function get(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function group(array $attributes, callable $callback): void
    {
        $this->groupStack[] = [
            'prefix'     => rtrim($attributes['prefix'] ?? '', '/'),
            'middleware' => (array) ($attributes['middleware'] ?? []),
        ];
        $callback($this);
        array_pop($this->groupStack);
    }

    public function routes(): array
    {
        return $this->routes;
    }

    private function add(string $method, string $path, callable|array $handler, array $middleware): void
    {
        $prefix = '';
        $groupMiddleware = [];
        foreach ($this->groupStack as $group) {
            $prefix .= $group['prefix'];
            $groupMiddleware = array_merge($groupMiddleware, $group['middleware']);
        }

        $full = '/' . trim($prefix . '/' . trim($path, '/'), '/');
        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $full);

        $this->routes[] = [
            'method'     => $method,
            'path'       => $full,
            'regex'      => '#^' . $regex . '$#u',
            'handler'    => $handler,
            'middleware' => array_merge($groupMiddleware, $middleware),
        ];
    }

    public function dispatch(Request $request): Response
    {
        $pathMatched = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path, $matches)) {
                continue;
            }
            $pathMatched = true;
            if ($route['method'] !== $request->method) {
                continue;
            }

            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            $request->setParams($params);

            $core = fn (Request $req): Response => $this->toResponse(
                $this->callHandler($route['handler'], $req, $params)
            );

            return $this->runMiddleware($route['middleware'], $request, $core);
        }

        if ($pathMatched) {
            throw new HttpException(405, 'این نوع درخواست برای این نشانی مجاز نیست.');
        }
        throw new HttpException(404, 'صفحه‌ای که دنبالش بودید پیدا نشد.');
    }

    private function runMiddleware(array $stack, Request $request, callable $core): Response
    {
        $next = $core;
        foreach (array_reverse($stack) as $alias) {
            $class = $this->aliases[$alias] ?? $alias;
            if (!class_exists($class)) {
                throw new \RuntimeException("Unknown middleware: {$alias}");
            }
            $instance = new $class();
            $next = fn (Request $req): Response => $instance->handle($req, $next);
        }
        return $next($request);
    }

    private function callHandler(callable|array $handler, Request $request, array $params): mixed
    {
        if (is_array($handler) && is_string($handler[0] ?? null)) {
            [$class, $method] = $handler;
            $controller = new $class($request);
            return $controller->$method(...array_values($params));
        }
        return $handler($request, ...array_values($params));
    }

    private function toResponse(mixed $result): Response
    {
        if ($result instanceof Response) {
            return $result;
        }
        if (is_array($result)) {
            return Response::json($result);
        }
        return Response::html((string) $result);
    }
}
