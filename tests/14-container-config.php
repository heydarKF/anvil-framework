<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/http-helpers.php';

use Core\Container;
use Core\Config;

echo "\n📦 فاز ۱۴: Container + Config\n";

// ─── ۱۴.۱ bind ساده ───
test('Container: bind + make', function () {
    $c = new Container();
    $c->bind('foo', fn() => 'bar');
    assertSame('bar', $c->make('foo'));
});

// ─── ۱۴.۲ singleton ───
test('Container: singleton همان instance برمی‌گرداند', function () {
    $c = new Container();
    $c->singleton('obj', fn() => new stdClass());
    $a = $c->make('obj');
    $b = $c->make('obj');
    assertTrue($a === $b);
});

// ─── ۱۴.۳ bind non-singleton هر بار جدید ───
test('Container: bind معمولی هر بار instance جدید', function () {
    $c = new Container();
    $c->bind('obj', fn() => new stdClass());
    $a = $c->make('obj');
    $b = $c->make('obj');
    assertTrue($a !== $b);
});

// ─── ۱۴.۴ instance ───
test('Container: instance از قبل ساخته', function () {
    $c = new Container();
    $obj = new stdClass();
    $c->instance('shared', $obj);
    assertTrue($c->make('shared') === $obj);
});

// ─── ۱۴.۵ autowire ───
test('Container: autowire class بدون constructor', function () {
    $c = new Container();

    $obj = $c->make(TestFixtures\TestController::class);
    assertInstanceOf(TestFixtures\TestController::class, $obj);
});

// ─── ۱۴.۶ autowire با dependency ───
test('Container: autowire با تزریق وابستگی', function () {
    $c = new Container();
    $c->bind(Config::class, fn() => (function () {
        $config = new class extends Config { public function __construct() {} };
        $config->boot(['app' => ['name' => 'test']]);
        return $config;
    })());

    $obj = $c->make(TestFixtures\TestController::class);
    assertInstanceOf(TestFixtures\TestController::class, $obj);
});

// ─── ۱۴.۷ has ───
test('Container: has', function () {
    $c = new Container();
    $c->bind('foo', fn() => 1);
    assertTrue($c->has('foo'));
    assertFalse($c->has('bar'));
    assertTrue($c->has(stdClass::class));   // کلاس موجود
});

// ─── ۱۴.۸ Config get با dot notation ───
test('Config: get dot notation', function () {
    $c = makeContainer();
    $config = $c->make(Config::class);
    assertSame('Anvil', $config->get('app.name'));
    assertSame(true, $config->get('app.debug'));
});

// ─── ۱۴.۹ Config default ───
test('Config: get با default', function () {
    $c = makeContainer();
    $config = $c->make(Config::class);
    assertSame('default', $config->get('missing.key', 'default'));
    assertNull($config->get('missing.key'));
});

// ─── ۱۴.۱۰ Config set + has ───
test('Config: set و has', function () {
    $c = makeContainer();
    $config = $c->make(Config::class);
    $config->set('new.key', 'value');
    assertTrue($config->has('new.key'));
    assertSame('value', $config->get('new.key'));
});

report();