<?php
declare(strict_types=1);

namespace Core;

class Response
{
    protected string $content;
    protected int $statusCode;
    protected array $headers;
    protected array $cookies = [];

    public function __construct(string $content = '', int $statusCode = 200, array $headers = [])
    {
        $this->content    = $content;
        $this->statusCode = $statusCode;
        $this->headers    = $headers;
    }

    // ─── Factories ───
    public static function make(string $content = '', int $status = 200, array $headers = []): static
    {
        return new static($content, $status, $headers);
    }

    public static function html(string $content, int $status = 200): static
    {
        return new static($content, $status, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public static function json(mixed $data, int $status = 200, array $headers = []): static
    {
        return new static(
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $status,
            array_merge(['Content-Type' => 'application/json; charset=utf-8'], $headers)
        );
    }

    public static function text(string $content, int $status = 200): static
    {
        return new static($content, $status, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    public static function redirect(string $url, int $status = 302): static
    {
        return new static('', $status, ['Location' => $url]);
    }

    public static function noContent(int $status = 204): static
    {
        return new static('', $status);
    }

    public static function notFound(string $message = 'صفحه یافت نشد'): static
    {
        return new static($message, 404, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public static function download(string $filePath, ?string $name = null): static
    {
        if (!is_file($filePath)) {
            return new static('File not found', 404);
        }
        $name ??= basename($filePath);
        return new static(file_get_contents($filePath), 200, [
            'Content-Type'        => 'application/octet-stream',
            'Content-Disposition' => "attachment; filename=\"{$name}\"",
            'Content-Length'      => (string) filesize($filePath),
        ]);
    }

    // ─── Chainable ───
    public function withHeader(string $name, string $value): static
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public function withHeaders(array $headers): static
    {
        $this->headers = array_merge($this->headers, $headers);
        return $this;
    }

    public function withCookie(
        string $name,
        string $value,
        int $expires = 0,
        string $path = '/',
        bool $secure = false,
        bool $httpOnly = true,
        string $sameSite = 'Lax'
    ): static {
        $this->cookies[] = compact('name', 'value', 'expires', 'path', 'secure', 'httpOnly', 'sameSite');
        return $this;
    }

    public function withStatus(int $status): static
    {
        $this->statusCode = $status;
        return $this;
    }

    // ─── Getters ───
    public function getContent(): string { return $this->content; }
    public function getStatusCode(): int { return $this->statusCode; }
    public function getHeaders(): array  { return $this->headers; }

    // ─── Send ───
    public function send(): void
    {
        if (headers_sent()) return;

        http_response_code($this->statusCode);

        foreach ($this->headers as $name => $value) {
            header("{$name}: {$value}");
        }

        foreach ($this->cookies as $c) {
            setcookie($c['name'], $c['value'], [
                'expires'  => $c['expires'],
                'path'     => $c['path'],
                'secure'   => $c['secure'],
                'httponly' => $c['httpOnly'],
                'samesite' => $c['sameSite'],
            ]);
        }

        echo $this->content;
    }
}