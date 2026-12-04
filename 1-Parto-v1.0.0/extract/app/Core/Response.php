<?php
declare(strict_types=1);

namespace App\Core;

class Response
{
    private array $headers = [
        'Content-Type'           => 'text/html; charset=utf-8',
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options'        => 'SAMEORIGIN',
        'Referrer-Policy'        => 'strict-origin-when-cross-origin',
    ];

    public function __construct(
        private string $body = '',
        private int $status = 200,
        array $headers = [],
    ) {
        $this->headers = array_merge($this->headers, $headers);
    }

    public static function html(string $body, int $status = 200): self
    {
        return new self($body, $status);
    }

    public static function json(mixed $data, int $status = 200): self
    {
        $body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return new self($body === false ? '{}' : $body, $status, [
            'Content-Type'  => 'application/json; charset=utf-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    public static function redirect(string $to, int $status = 302): self
    {
        $location = preg_match('#^https?://#i', $to) ? $to : url($to);
        return new self('', $status, ['Location' => $location]);
    }

    public function withHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        return $this->body;
    }

    public function revalidate(Request $request, int $maxAge = 60): self
    {
        $etag = '"' . substr(sha1($this->body), 0, 20) . '"';
        $this->headers['ETag'] = $etag;
        $this->headers['Cache-Control'] = 'public, max-age=' . $maxAge . ', stale-while-revalidate=300';
        if (trim((string) $request->header('If-None-Match', '')) === $etag) {
            $this->status = 304;
            $this->body = '';
        }
        return $this;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            foreach ($this->headers as $name => $value) {
                header($name . ': ' . $value);
            }
        }
        echo $this->body;
    }
}
