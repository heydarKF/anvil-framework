<?php
declare(strict_types=1);

/**
 * Anvil — نقطه ورود اصلی
 */

// ─── Env variables ───
$envFile = __DIR__ . '/../.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        if (!str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $_ENV[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
    }
}

require __DIR__ . '/../vendor/autoload.php';

use Core\Application;
use Core\Request;

// ─── Boot ───
$app = Application::boot(dirname(__DIR__));

// ─── Router instance برای routes/web.php ───
$router = $app->router();

// ─── بارگذاری routes ───
require $app->basePath() . '/routes/web.php';

// ─── Dispatch ───
try {
    $request  = Request::capture();
    $response = $router->dispatch($request);
    $response->send();
} catch (\Throwable $e) {
    http_response_code(500);
    if (($_ENV['APP_DEBUG'] ?? 'true') === 'true') {
        echo '<pre style="direction:ltr;text-align:left;background:#0f172a;color:#e2e8f0;padding:1rem;border-radius:.5rem;font-size:.85rem;">';
        echo htmlspecialchars($e->getMessage() . "\n\n" . $e->getTraceAsString());
        echo '</pre>';
    } else {
        echo 'Internal Server Error';
    }
}