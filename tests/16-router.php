<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/http-helpers.php';

use Core\Request;
use Core\Response;

echo "\n📦 فاز ۱۶: Router\n";

// ─── ۱۶.۱ basic GET ───
test('Router: GET ساده', function () {
    $router = makeRouter();
    $router->get('/', fn($r) => Response::html('home'));

    $res = $router->dispatch(makeRequest('GET', '/'));
    assertSame('home', $res->getContent());
});

// ─── ۱۶.۲ 404 ───
test('Router: 404 برای مسیر ناموجود', function () {
    $router = makeRouter();
    $router->get('/', fn($r) => Response::html('home'));

    $res = $router->dispatch(makeRequest('GET', '/missing'));
    assertSame(404, $res->getStatusCode());
});

// ─── ۱۶.۳ 404 JSON برای AJAX ───
test('Router: 404 JSON برای درخواست AJAX', function () {
    $router = makeRouter();
    $req = makeRequest('GET', '/missing', [], [], ['X-Requested-With' => 'XMLHttpRequest']);
    $res = $router->dispatch($req);

    assertSame(404, $res->getStatusCode());
    assertSame('application/json; charset=utf-8', $res->getHeaders()['Content-Type']);
});

// ─── ۱۶.۴ POST ───
test('Router: POST route', function () {
    $router = makeRouter();
    $router->post('/users', fn($r) => Response::json(['created' => true], 201));

    $res = $router->dispatch(makeRequest('POST', '/users'));
    assertSame(201, $res->getStatusCode());
});

// ─── ۱۶.۵ PUT ───
test('Router: PUT route', function () {
    $router = makeRouter();
    $router->put('/users/5', fn($r) => Response::json(['updated' => true]));

    $res = $router->dispatch(makeRequest('PUT', '/users/5'));
    $decoded = json_decode($res->getContent(), true);
    assertTrue($decoded['updated']);
});

// ─── ۱۶.۶ DELETE ───
test('Router: DELETE route', function () {
    $router = makeRouter();
    $router->delete('/users/5', fn($r) => Response::json(['deleted' => true]));

    $res = $router->dispatch(makeRequest('DELETE', '/users/5'));
    assertSame(200, $res->getStatusCode());
});

// ─── ۱۶.۷ Route Param ───
test('Router: route param {id}', function () {
    $router = makeRouter();
    $router->get('/users/{id}', fn($r) => Response::json(['id' => $r->param('id')]));

    $res = $router->dispatch(makeRequest('GET', '/users/42'));
    $decoded = json_decode($res->getContent(), true);
    assertSame('42', $decoded['id']);
});

// ─── ۱۶.۸ چند Route Param ───
test('Router: چند route param', function () {
    $router = makeRouter();
    $router->get('/posts/{post}/comments/{comment}',
        fn($r) => Response::json(['post' => $r->param('post'), 'comment' => $r->param('comment')]));

    $res = $router->dispatch(makeRequest('GET', '/posts/10/comments/99'));
    $decoded = json_decode($res->getContent(), true);
    assertSame('10', $decoded['post']);
    assertSame('99', $decoded['comment']);
});

// ─── ۱۶.۹ URL generation ───
test('Router: url() از نام route', function () {
    $router = makeRouter();
    $router->get('/users/{id}', fn($r) => Response::html(''), 'users.show');

    $url = $router->url('users.show', ['id' => 5]);
    assertSame('/users/5', $url);
});

// ─── ۱۶.۱۰ URL با basePath ───
test('Router: url() با basePath', function () {
    $router = makeRouter();
    $router->setBasePath('/app');
    $router->get('/users/{id}', fn($r) => Response::html(''), 'users.show');

    assertSame('/app/users/5', $router->url('users.show', ['id' => 5]));
});

// ─── ۱۶.۱۱ Route Group ───
test('Router: route group با prefix', function () {
    $router = makeRouter();
    $router->group(['prefix' => '/admin'], function ($r) {
        $r->get('/users', fn($req) => Response::html('admin-users'));
    });

    $res = $router->dispatch(makeRequest('GET', '/admin/users'));
    assertSame('admin-users', $res->getContent());
});

// ─── ۱۶.۱۲ Nested Group ───
test('Router: nested group', function () {
    $router = makeRouter();
    $router->group(['prefix' => '/api'], function ($r) {
        $r->group(['prefix' => '/v1'], function ($r2) {
            $r2->get('/posts', fn($req) => Response::html('api-v1-posts'));
        });
    });

    $res = $router->dispatch(makeRequest('GET', '/api/v1/posts'));
    assertSame('api-v1-posts', $res->getContent());
});

// ─── ۱۶.۱۳ Controller@method ───
test('Router: Controller@method', function () {
    $router = makeRouter();
    $router->get('/test', 'TestFixtures\TestController@index');

    $res = $router->dispatch(makeRequest('GET', '/test'));
    $decoded = json_decode($res->getContent(), true);
    assertSame('index', $decoded['page']);
});

// ─── ۱۶.۱۴ Controller با param ───
test('Router: Controller با param injection', function () {
    $router = makeRouter();
    $router->get('/test/{id}', 'TestFixtures\TestController@show');

    $res = $router->dispatch(makeRequest('GET', '/test/77'));
    $decoded = json_decode($res->getContent(), true);
    assertSame('77', $decoded['id']);
});

// ─── ۱۶.۱۵ Controller با Request ───
test('Router: Controller با Request injection', function () {
    $router = makeRouter();
    $router->post('/test', 'TestFixtures\TestController@store');

    $req = makeRequest('POST', '/test', [], ['name' => 'علی']);
    $res = $router->dispatch($req);
    $decoded = json_decode($res->getContent(), true);
    assertSame(true, $decoded['created']);
    assertSame('علی', $decoded['input']['name']);
});

// ─── ۱۶.۱۶ Route name تکراری ───
test('Router: نام تکراری route خطا می‌دهد', function () {
    $router = makeRouter();
    $router->get('/a', fn($r) => Response::html(''), 'dup');

    $threw = false;
    try {
        $router->get('/b', fn($r) => Response::html(''), 'dup');
    } catch (\RuntimeException $e) {
        $threw = true;
    }
    assertTrue($threw);
});

// ─── ۱۶.۱۷ url() برای route ناموجود ───
test('Router: url() برای route ناموجود خطا می‌دهد', function () {
    $router = makeRouter();
    $threw = false;
    try {
        $router->url('nope');
    } catch (\RuntimeException $e) {
        $threw = true;
    }
    assertTrue($threw);
});

// ─── ۱۶.۱۸ basePath در dispatch ───
test('Router: basePath در dispatch اعمال می‌شود', function () {
    $router = makeRouter();
    $router->setBasePath('/app');
    $router->get('/home', fn($r) => Response::html('home'));

    $res = $router->dispatch(makeRequest('GET', '/app/home'));
    assertSame('home', $res->getContent());
});

// ─── ۱۶.۱۹ 404 handler کاستوم ───
test('Router: notFoundHandler کاستوم', function () {
    $router = makeRouter();
    $router->setNotFoundHandler(fn($r) => Response::html('custom 404', 404));

    $res = $router->dispatch(makeRequest('GET', '/missing'));
    assertSame(404, $res->getStatusCode());
    assertSame('custom 404', $res->getContent());
});

// ─── ۱۶.۲۰ query string نادیده گرفته می‌شود ───
test('Router: query string روی path اثر ندارد', function () {
    $router = makeRouter();
    $router->get('/search', fn($r) => Response::html($r->query('q', 'none')));

    $res = $router->dispatch(makeRequest('GET', '/search?q=hello'));
    assertSame('hello', $res->getContent());
});

report();