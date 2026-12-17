<?php
declare(strict_types=1);

namespace Core\Middleware;

use Core\Auth\Auth;
use Core\Request;
use Core\Response;

class GuestMiddleware implements MiddlewareInterface
{
    public function __construct(private Auth $auth) {}

    public function handle(Request $request, callable $next, string ...$params): Response
    {
        if ($this->auth->check()) {
            return (new Response())->redirect('/dashboard');
        }
        return $next($request);
    }
}