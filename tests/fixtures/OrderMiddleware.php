<?php
declare(strict_types=1);

namespace TestFixtures;

use Core\Middleware\MiddlewareInterface;
use Core\Request;
use Core\Response;

class OrderMiddleware implements MiddlewareInterface
{
    public static array $log = [];

    public function handle(Request $request, callable $next, string ...$params): Response
    {
        self::$log[] = $params[0] ?? 'unknown';
        return $next($request);
    }
}