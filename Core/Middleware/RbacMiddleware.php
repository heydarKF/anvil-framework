<?php
declare(strict_types=1);

namespace Core\Middleware;

use Core\Auth\Auth;
use Core\Auth\Rbac;
use Core\Request;
use Core\Response;

class RbacMiddleware implements MiddlewareInterface
{
    public function __construct(
        private Auth $auth,
        private Rbac $rbac
    ) {}

    public function handle(Request $request, callable $next, string ...$params): Response
    {
        $userId = $this->auth->id();
        if (!$userId) {
            return (new Response())->redirect('/login');
        }

        foreach ($params as $param) {
            // فرمت: role:admin | permission:edit-posts
            [$type, $value] = array_pad(explode(':', $param, 2), 2, null);
            if (!$type || !$value) continue;

            $ok = match ($type) {
                'role'       => $this->rbac->hasRole($userId, $value),
                'permission' => $this->rbac->hasPermission($userId, $value),
                'roles'      => $this->rbac->hasAnyRole($userId, explode('|', $value)),
                'perms'      => $this->rbac->hasAnyPermission($userId, explode('|', $value)),
                default      => false,
            };

            if (!$ok) {
                if ($request->isAjax()) {
                    return (new Response())->json(['ok' => false, 'message' => 'دسترسی غیرمجاز'], 403);
                }
                return (new Response())->status(403)->html('403 — دسترسی غیرمجاز');
            }
        }

        return $next($request);
    }
}