<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/http-helpers.php';

use Core\Response;
use TestFixtures\OrderMiddleware;

echo "\n📦 فاز ۱۷: Middleware Pipeline\n";

// ─── ۱۷.۱ middleware روی route ───
test('Middleware: اجرا روی route', function () {
    $router = makeRouter();
    $router->get('/x', fn($r) => Response::html('ok'), null, [
        'TestFixtures\AddHeaderMiddleware'
    ]);

    $res = $router->dispatch(makeRequest('GET', '/x'));
    assertSame('passed', $res->getHeaders()['X-Middleware'] ?? null);
});

// ─── ۱۷.۲ middleware گروهی ───
test('Middleware: گروهی', function () {
    $router = makeRouter();
    $router->group(['prefix' => '/api', 'middleware' => ['TestFixtures\AddHeaderMiddleware']], function ($r) {
        $r->get('/users', fn($req) => Response::html('users'));
    });

    $res = $router->dispatch(makeRequest('GET', '/api/users'));
    assertSame('passed', $res->getHeaders()['X-Middleware'] ?? null);
});

// ─── ۱۷.۳ middleware جلوی اجرا می‌گیرد ───
test('Middleware: Block جلوی handler را می‌گیرد', function () {
    $router = makeRouter();
    $called = false;
    $router->get('/blocked', function ($r) use (&$called) {
        $called = true;
        return Response::html('never');
    }, null, ['TestFixtures\BlockMiddleware']);

    $res = $router->dispatch(makeRequest('GET', '/blocked'));
    assertSame(403, $res->getStatusCode());
    assertFalse($called);
});

// ─── ۱۷.۴ global middleware ───
test('Middleware: global روی همه routes', function () {
    $router = makeRouter();
    $router->middleware('TestFixtures\AddHeaderMiddleware');
    $router->get('/x', fn($r) => Response::html('ok'));

    $res = $router->dispatch(makeRequest('GET', '/x'));
    assertSame('passed', $res->getHeaders()['X-Middleware'] ?? null);
});

// ─── ۱۷.۵ ترتیب اجرا ───
test('Middleware: ترتیب اجرا درست', function () {
    OrderMiddleware::$log = [];
    $router = makeRouter();

    $router->group(['middleware' => ['TestFixtures\OrderMiddleware:first']], function ($r) {
        $r->get('/order', fn($req) => Response::html('ok'), null, [
            'TestFixtures\OrderMiddleware:second',
        ]);
    });

    $router->dispatch(makeRequest('GET', '/order'));

    assertSame(['first', 'second'], OrderMiddleware::$log);
});

// ─── ۱۷.۶ پارامتر middleware ───
test('Middleware: پارامتر پاس داده می‌شود', function () {
    $router = makeRouter();
    $router->get('/p', fn($r) => Response::html('ok'), null, [
        'TestFixtures\ParamMiddleware:foo,bar',
    ]);

    $res = $router->dispatch(makeRequest('GET', '/p'));
    assertSame('foo,bar', $res->getHeaders()['X-Param'] ?? null);
});

// ─── ۱۷.۷ middleware + route param ───
test('Middleware: با route param هم‌زمان', function () {
    $router = makeRouter();
    $router->get('/users/{id}', fn($r) => Response::json(['id' => $r->param('id')]), null, [
        'TestFixtures\AddHeaderMiddleware'
    ]);

    $res = $router->dispatch(makeRequest('GET', '/users/9'));
    $decoded = json_decode($res->getContent(), true);
    assertSame('9', $decoded['id']);
    assertSame('passed', $res->getHeaders()['X-Middleware'] ?? null);
});

// ─── ۱۷.۸ چند middleware روی هم ───
test('Middleware: چند middleware زنجیره‌ای', function () {
    $router = makeRouter();
    $router->get('/multi', fn($r) => Response::html('x'), null, [
        'TestFixtures\AddHeaderMiddleware',
        'TestFixtures\AddHeaderMiddleware',
    ]);

    $res = $router->dispatch(makeRequest('GET', '/multi'));
    // هر دو اجرا شدن (header overwrite می‌شود)
    assertSame('passed', $res->getHeaders()['X-Middleware'] ?? null);
});

report();