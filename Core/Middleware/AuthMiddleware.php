<?php
declare(strict_types=1);

namespace Core\Middleware;

use Core\Auth\Auth;
use Core\Request;
use Core\Response;

class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(private Auth $auth) {}

    public function handle(Request $request, callable $next, string ...$params): Response
    {
        if (!$this->auth->check()) {
            if ($request->isAjax()) {
                return (new Response())->json(['ok' => false, 'message' => 'ابتدا وارد شوید'], 401);
            }
            return (new Response())->redirect('/login');
        }

        return $next($request);
    }
}