<?php
declare(strict_types=1);

$base = dirname(__DIR__);

// ─── Test environment defaults ───
$_ENV['APP_KEY'] ??= 'test_key_123456789012345678901234'; // 32 chars for testing
$_ENV['APP_ENV'] ??= 'testing';
$_ENV['APP_DEBUG'] ??= true;
$_ENV['SESSION_SECURE_COOKIE'] ??= false;
$_ENV['SESSION_ENCRYPT'] ??= false;

// ─── Composer autoloader (برای Twig و helpers) ───
$composerAutoload = $base . '/vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require $composerAutoload;
}

spl_autoload_register(function (string $class) use ($base) {
    $map = [
        'Core\\'         => $base . '/Core/',
        'App\\'          => $base . '/App/',
        'TestFixtures\\' => __DIR__ . '/fixtures/',
    ];

    foreach ($map as $prefix => $path) {
        if (str_starts_with($class, $prefix)) {
            $relative = substr($class, strlen($prefix));
            $file = $path . str_replace('\\', '/', $relative) . '.php';
            if (file_exists($file)) require $file;
            return;
        }
    }
});
if (!function_exists('url')) {
    require_once $base . '/Core/View/helpers.php';
}

use Core\Database\Database;

Database::getInstance()->configure([
    'default' => [
        'driver'   => $_ENV['DB_DRIVER']   ?? 'mysql',
        'host'     => $_ENV['DB_HOST']     ?? '127.0.0.1',
        'port'     => (int) ($_ENV['DB_PORT'] ?? 3306),
        'database' => $_ENV['DB_NAME']     ?? 'anvil_test',
        'username' => $_ENV['DB_USER']     ?? 'root',
        'password' => $_ENV['DB_PASSWORD'] ?? 'root',
        'charset'  => 'utf8mb4',
    ],
]);