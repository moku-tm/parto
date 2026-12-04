<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected ?string $layout = 'public';

    public function __construct(protected Request $request)
    {
    }

    protected function view(string $template, array $data = [], ?string $layout = null, int $status = 200): Response
    {
        $layout = $layout ?? $this->layout;
        if ($this->request->header('X-Parto-Partial') === '1' && in_array($layout, ['public', 'admin', 'auth'], true)) {
            return Response::html(View::renderPartial($template, $data, $layout), $status)
                ->withHeader('Cache-Control', 'no-store')
                ->withHeader('Vary', 'X-Parto-Partial');
        }
        return Response::html(View::render($template, $data, $layout), $status)->withHeader('Vary', 'X-Parto-Partial');
    }

    protected function json(mixed $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    protected function redirect(string $to): Response
    {
        return Response::redirect($to);
    }

    protected function back(string $fallback = '/'): Response
    {
        $ref = $this->request->header('Referer', '') ?? '';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($ref !== '' && $host !== '' && parse_url($ref, PHP_URL_HOST) === explode(':', $host)[0]) {
            return Response::redirect($ref);
        }
        return Response::redirect($fallback);
    }
}
