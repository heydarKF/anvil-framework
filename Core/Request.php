<?php
declare(strict_types=1);

namespace Core;

class Request
{
    protected string $method;
    protected string $path;
    protected array $query;
    protected array $body;
    protected array $files;
    protected array $cookies;
    protected array $headers;
    protected array $server;
    protected array $routeParams = [];
    protected ?array $jsonCache = null;

    public function __construct(
        array $query = [],
        array $body = [],
        array $files = [],
        array $cookies = [],
        array $server = [],
        array $headers = []
    ) {
        $this->query   = $query;
        $this->body    = $body;
        $this->files   = $files;
        $this->cookies = $cookies;
        $this->server  = $server;
        $this->headers = $this->normalizeHeaders($headers);

        // ─── پارس query string از URI (برای تست و موارد خاص) ───
        $qs = parse_url($server['REQUEST_URI'] ?? '', PHP_URL_QUERY);
        if ($qs) {
            $parsed = [];
            parse_str($qs, $parsed);
            $this->query = array_merge($parsed, $this->query);
        }

        $this->method = strtoupper($server['REQUEST_METHOD'] ?? 'GET');
        $this->path   = parse_url($server['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        // Method spoofing (برای PUT/DELETE از فرم HTML)
        if ($this->method === 'POST' && isset($this->body['_method'])) {
            $spoofed = strtoupper((string) $this->body['_method']);
            if (in_array($spoofed, ['PUT', 'PATCH', 'DELETE'], true)) {
                $this->method = $spoofed;
            }
        }
    }

    public static function capture(): static
    {
        return new static($_GET, $_POST, $_FILES, $_COOKIE, $_SERVER, self::extractHeaders($_SERVER));
    }

    // ─── Basic Getters ───
    public function getMethod(): string { return $this->method; }
    public function getPath(): string   { return $this->path; }

    public function isMethod(string $m): bool { return $this->method === strtoupper($m); }
    public function isGet(): bool    { return $this->isMethod('GET'); }
    public function isPost(): bool   { return $this->isMethod('POST'); }
    public function isPut(): bool    { return $this->isMethod('PUT'); }
    public function isDelete(): bool { return $this->isMethod('DELETE'); }

    public function isAjax(): bool
    {
        return strtolower((string) $this->header('X-Requested-With', '')) === 'xmlhttprequest';
    }

    public function isJson(): bool
    {
        return str_contains(strtolower((string) $this->header('Content-Type', '')), 'application/json');
    }

    public function wantsJson(): bool
    {
        $accept = strtolower((string) $this->header('Accept', ''));
        return $this->isAjax() || $this->isJson() || str_contains($accept, 'application/json');
    }

    // ─── Input ───
    public function query(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) return $this->query;
        return $this->query[$key] ?? $default;
    }

    public function body(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) return $this->body;
        return $this->body[$key] ?? $default;
    }

    public function json(): array
    {
        if ($this->jsonCache !== null) return $this->jsonCache;

        $raw = file_get_contents('php://input');
        if (!$raw) return $this->jsonCache = [];

        $decoded = json_decode($raw, true);
        return $this->jsonCache = is_array($decoded) ? $decoded : [];
    }

    /** از query + body + json merge */
    public function input(?string $key = null, mixed $default = null): mixed
    {
        $all = array_merge($this->query, $this->body, $this->json());
        if ($key === null) return $all;
        return $all[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->query, $this->body, $this->json());
    }

    public function only(array $keys): array
    {
        return array_intersect_key($this->all(), array_flip($keys));
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->all());
    }

    // ─── Files ───
    public function file(?string $key = null): mixed
    {
        if ($key === null) return $this->files;
        return $this->files[$key] ?? null;
    }

    public function hasFile(string $key): bool
    {
        return isset($this->files[$key]);
    }

    // ─── Cookies ───
    public function cookie(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) return $this->cookies;
        return $this->cookies[$key] ?? $default;
    }

    // ─── Headers ───
    public function header(string $name, mixed $default = null): mixed
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    public function headers(): array { return $this->headers; }

    // ─── Server ───
    public function server(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) return $this->server;
        return $this->server[$key] ?? $default;
    }

    public function ip(): string
    {
        return $this->server['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    public function userAgent(): string
    {
        return $this->server['HTTP_USER_AGENT'] ?? '';
    }

    public function uri(): string { return $this->path; }

    public function fullUrl(): string
    {
        $scheme = (!empty($this->server['HTTPS']) && $this->server['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $this->server['HTTP_HOST'] ?? 'localhost';
        return "{$scheme}://{$host}{$this->path}";
    }

    // ─── Route Params ───
    public function setRouteParams(array $params): void { $this->routeParams = $params; }
    public function routeParams(): array { return $this->routeParams; }
    public function param(string $key, mixed $default = null): mixed
    {
        return $this->routeParams[$key] ?? $default;
    }

    // ─── Internals ───
    protected function normalizeHeaders(array $headers): array
    {
        $out = [];
        foreach ($headers as $name => $value) {
            $out[strtolower($name)] = $value;
        }
        return $out;
    }

    protected static function extractHeaders(array $server): array
    {
        $headers = [];
        foreach ($server as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
                $headers[$name] = $value;
            }
        }
        if (isset($server['CONTENT_TYPE']))   $headers['Content-Type']   = $server['CONTENT_TYPE'];
        if (isset($server['CONTENT_LENGTH'])) $headers['Content-Length'] = $server['CONTENT_LENGTH'];
        return $headers;
    }
}