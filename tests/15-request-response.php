<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/http-helpers.php';

use Core\Request;
use Core\Response;

echo "\n📦 فاز ۱۵: Request + Response\n";

// ─── REQUEST ───
// ─── ۱۵.۱ method ───
test('Request: getMethod', function () {
    assertSame('GET', makeRequest('GET')->getMethod());
    assertSame('POST', makeRequest('POST')->getMethod());
    assertSame('DELETE', makeRequest('DELETE')->getMethod());
});

// ─── ۱۵.۲ path ───
test('Request: getPath', function () {
    assertSame('/users/5', makeRequest('GET', '/users/5')->getPath());
    assertSame('/', makeRequest('GET', '/')->getPath());
    assertSame('/api/v1', makeRequest('GET', '/api/v1?x=1')->getPath());
});

// ─── ۱۵.۳ query ───
test('Request: query params', function () {
    $r = makeRequest('GET', '/', ['page' => '2', 'sort' => 'name']);
    assertSame('2', $r->query('page'));
    assertSame('name', $r->query('sort'));
    assertNull($r->query('missing'));
    assertSame('def', $r->query('missing', 'def'));
});

// ─── ۱۵.۴ body ───
test('Request: body params', function () {
    $r = makeRequest('POST', '/', [], ['name' => 'علی', 'age' => '30']);
    assertSame('علی', $r->body('name'));
    assertSame('30', $r->body('age'));
});

// ─── ۱۵.۵ input (merge) ───
test('Request: input merge query + body', function () {
    $r = makeRequest('POST', '/', ['page' => '1'], ['name' => 'علی']);
    assertSame('1', $r->input('page'));
    assertSame('علی', $r->input('name'));
});

// ─── ۱۵.۶ has ───
test('Request: has', function () {
    $r = makeRequest('POST', '/', ['a' => '1'], ['b' => '2']);
    assertTrue($r->has('a'));
    assertTrue($r->has('b'));
    assertFalse($r->has('c'));
});

// ─── ۱۵.۷ isMethod ───
test('Request: isMethod helpers', function () {
    $r = makeRequest('GET');
    assertTrue($r->isGet());
    assertTrue($r->isMethod('GET'));
    assertFalse($r->isPost());

    $r = makeRequest('POST');
    assertTrue($r->isPost());
});

// ─── ۱۵.۸ method spoofing ───
test('Request: method spoofing', function () {
    $r = makeRequest('POST', '/', [], ['_method' => 'DELETE']);
    assertSame('DELETE', $r->getMethod());
});

// ─── ۱۵.۹ headers ───
test('Request: header + normalize', function () {
    $r = makeRequest('GET', '/', [], [], ['X-Api-Key' => 'secret']);
    assertSame('secret', $r->header('X-Api-Key'));
    assertSame('secret', $r->header('x-api-key'));   // case-insensitive
});

// ─── ۱۵.۱۰ cookies ───
test('Request: cookie', function () {
    $r = makeRequest('GET', '/', [], [], [], ['session_id' => 'abc']);
    assertSame('abc', $r->cookie('session_id'));
    assertNull($r->cookie('missing'));
});

// ─── ۱۵.۱۱ isAjax ───
test('Request: isAjax', function () {
    $r = makeRequest('GET', '/', [], [], ['X-Requested-With' => 'XMLHttpRequest']);
    assertTrue($r->isAjax());

    $r = makeRequest('GET');
    assertFalse($r->isAjax());
});

// ─── ۱۵.۱۲ wantsJson ───
test('Request: wantsJson', function () {
    $r = makeRequest('GET', '/', [], [], ['Accept' => 'application/json']);
    assertTrue($r->wantsJson());

    $r = makeRequest('GET', '/', [], [], ['X-Requested-With' => 'XMLHttpRequest']);
    assertTrue($r->wantsJson());
});

// ─── ۱۵.۱۳ routeParams ───
test('Request: routeParams', function () {
    $r = makeRequest('GET', '/users/5');
    $r->setRouteParams(['id' => '5']);
    assertSame('5', $r->param('id'));
    assertNull($r->param('missing'));
});

// ─── RESPONSE ───
// ─── ۱۵.۱۴ json ───
test('Response: json', function () {
    $r = Response::json(['ok' => true, 'data' => [1, 2, 3]]);
    assertSame(200, $r->getStatusCode());
    assertSame('application/json; charset=utf-8', $r->getHeaders()['Content-Type']);

    $decoded = json_decode($r->getContent(), true);
    assertSame(true, $decoded['ok']);
});

// ─── ۱۵.۱۵ html ───
test('Response: html', function () {
    $r = Response::html('<h1>Hi</h1>');
    assertSame(200, $r->getStatusCode());
    assertSame('text/html; charset=utf-8', $r->getHeaders()['Content-Type']);
    assertSame('<h1>Hi</h1>', $r->getContent());
});

// ─── ۱۵.۱۶ redirect ───
test('Response: redirect', function () {
    $r = Response::redirect('/login');
    assertSame(302, $r->getStatusCode());
    assertSame('/login', $r->getHeaders()['Location']);
});

// ─── ۱۵.۱۷ noContent ───
test('Response: noContent', function () {
    $r = Response::noContent();
    assertSame(204, $r->getStatusCode());
    assertSame('', $r->getContent());
});

// ─── ۱۵.۱۸ withHeader ───
test('Response: withHeader chainable', function () {
    $r = Response::json(['ok' => true])
        ->withHeader('X-Custom', 'value')
        ->withHeader('X-Other', '2');

    assertSame('value', $r->getHeaders()['X-Custom']);
    assertSame('2', $r->getHeaders()['X-Other']);
});

// ─── ۱۵.۱۹ withStatus ───
test('Response: withStatus', function () {
    $r = Response::html('x')->withStatus(201);
    assertSame(201, $r->getStatusCode());
});

// ─── ۱۵.۲۰ withCookie ───
test('Response: withCookie قابل ست کردن', function () {
    $r = Response::html('x')->withCookie('token', 'abc', time() + 3600);
    // فقط چک می‌کنیم خطا نمی‌ده
    assertTrue(true);
});

report();