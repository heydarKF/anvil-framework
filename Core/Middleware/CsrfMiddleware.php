<?php

declare(strict_types=1);

namespace Core\Middleware;

use Core\Auth\Csrf;
use Core\Request;
use Core\Response;

class CsrfMiddleware implements MiddlewareInterface
{
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    public function __construct(
        private Csrf $csrf,
        private array $except = []   // مثلا ['/webhooks/*']
    ) {}

    public function handle(Request $request, callable $next, string ...$params): Response
    {
        if (in_array(strtoupper($request->getMethod()), self::SAFE_METHODS, true)) {
            return $next($request);
        }

        $uri = $request->uri();
        foreach ($this->except as $pattern) {
            if (fnmatch($pattern, $uri)) return $next($request);
        }

        $token = $request->input('_token')
            ?? $request->header('X-CSRF-TOKEN')
            ?? $request->header('X-XSRF-TOKEN');

        if (!$this->csrf->verify($token)) {
            if ($request->isAjax() || $request->wantsJson()) {
                return Response::json(['ok' => false, 'message' => 'CSRF token mismatch'], 419);
            }
            return Response::html('419 — CSRF token mismatch', 419);
        }

        return $next($request);
    }
}
