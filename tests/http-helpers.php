<?php
declare(strict_types=1);

use Core\Request;
use Core\Response;
use Core\Container;
use Core\Config;
use Core\Router;

/**
 * ساخت Request دستی برای تست (بدون HTTP واقعی)
 */
function makeRequest(
    string $method = 'GET',
    string $path = '/',
    array $query = [],
    array $body = [],
    array $headers = [],
    array $cookies = []
): Request {
    $server = [
        'REQUEST_METHOD' => strtoupper($method),
        'REQUEST_URI'    => $path,
        'HTTP_HOST'      => 'localhost',
    ];

    foreach ($headers as $k => $v) {
        $server['HTTP_' . strtoupper(str_replace('-', '_', $k))] = $v;
    }

    return new Request($query, $body, [], $cookies, $server, $headers);
}

/**
 * ساخت Container پایه با Config تست
 */
/**
 * Boot کردن Application (اگه قبلاً boot نشده)
 */
function bootTestApplication(): \Core\Application
{
    try {
        return \Core\Application::getInstance();
    } catch (\RuntimeException) {
        return \Core\Application::boot(dirname(__DIR__));
    }
}

/**
 * ساخت Container پایه (بدون Application)
 */
function makeContainer(): Container
{
    $c = new Container();

    $config = new class extends Config {
        public function __construct() {}
        public function boot(array $items): void { $this->items = $items; }
    };
    $config->boot(['app' => ['name' => 'Anvil', 'debug' => true]]);

    $c->instance(Config::class, $config);
    $c->instance(Container::class, $c);

    return $c;
}

/**
 * ساخت Router با Container کامل Application
 */
function makeRouter(): Router
{
    // اگه تست‌های جداگانه هستند (16, 17) → Application boot می‌شه
    // اگه Integration تست هست (19) → همون instance موجود استفاده می‌شه
    try {
        $container = \Core\Application::getInstance()->container();
    } catch (\RuntimeException) {
        // هنوز boot نشده، پس خودمون با container ساده شروع می‌کنیم
        // ولی برای middleware ها، Application لازمه
        $container = bootTestApplication()->container();
    }

    return new Router($container);
}