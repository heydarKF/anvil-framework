<?php
declare(strict_types=1);

use Core\Session;
use Core\Auth\{Auth, Csrf, RateLimiter, RememberMe, Rbac};
use Core\Database\Database;
use App\Models\User;

// ─── جلوگیری از ارسال header در CLI ───
if (PHP_SAPI === 'cli' && !ob_get_level()) {
    ob_start();
}

function makeSession(array $overrides = []): Session
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_write_close();
    }

    @session_id('sess_' . bin2hex(random_bytes(8)));
    $_SESSION = [];

    return new Session(array_merge([
        'name'      => 'test_sess_' . uniqid(),
        'lifetime'  => 3600,
        'secure'    => false,
        'httponly'  => true,
        'same_site' => 'Lax',
    ], $overrides));
}

function makeAuthContext(array $authConfig = []): array
{
    $session  = makeSession();
    $db       = Database::getInstance();
    $csrf     = new Csrf($session);
    $limiter  = new RateLimiter($db);
    $remember = new RememberMe($db);
    $rbac     = new Rbac($db, 'roles', 'permissions', 'user_roles', 'permission_role');

    $auth = new Auth(
        session:     $session,
        remember:    $remember,
        rateLimiter: $limiter,
        userClass:   \App\Models\User::class,
        config:      array_merge([
            'identifier'   => 'email',
            'password'     => 'password',
            'max_attempts' => 3,
            'decay'        => 60,
            'bcrypt_cost'  => 4,
        ], $authConfig)
    );

    return compact('session', 'db', 'csrf', 'limiter', 'remember', 'rbac', 'auth');
}