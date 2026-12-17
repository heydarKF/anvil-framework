<?php
declare(strict_types=1);

namespace TestFixtures;

use Core\Middleware\MiddlewareInterface;
use Core\Request;
use Core\Response;

class BlockMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next, string ...$params): Response
    {
        return Response::json(['ok' => false, 'message' => 'blocked'], 403);
    }
}
