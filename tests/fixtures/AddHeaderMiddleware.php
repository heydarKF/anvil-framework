<?php
declare(strict_types=1);

namespace TestFixtures;

use Core\Middleware\MiddlewareInterface;
use Core\Request;
use Core\Response;

class AddHeaderMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next, string ...$params): Response
    {
        $response = $next($request);
        return $response->withHeader('X-Middleware', 'passed');
    }
}