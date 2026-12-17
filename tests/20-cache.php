<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';

use Core\Cache\CacheManager;

echo "\n📦 فاز ۲۰: Cache\n";

function makeCache(string $driver = 'array'): CacheManager
{
    return new CacheManager([
        'default' => $driver,
        'stores'  => [
            'array' => ['driver' => 'array'],
            'file'  => [
                'driver' => 'file',
                'path'   => sys_get_temp_dir() . '/omni_cache_' . uniqid(),
                'prefix' => 'test:',
            ],
        ],
    ]);
}

// ─── ۲۰.۱ set/get ───
test('Cache: set و get ساده', function () {
    $c = makeCache();
    $c->set('foo', 'bar');
    assertSame('bar', $c->get('foo'));
});

// ─── ۲۰.۲ default ───
test('Cache: get با default', function () {
    $c = makeCache();
    assertSame('default', $c->get('missing', 'default'));
});

// ─── ۲۰.۳ has ───
test('Cache: has', function () {
    $c = makeCache();
    assertFalse($c->has('foo'));
    $c->set('foo', 'bar');
    assertTrue($c->has('foo'));
});

// ─── ۲۰.۴ forget ───
test('Cache: forget', function () {
    $c = makeCache();
    $c->set('foo', 'bar');
    $c->forget('foo');
    assertFalse($c->has('foo'));
});

// ─── ۲۰.۵ flush ───
test('Cache: flush همه را پاک می‌کند', function () {
    $c = makeCache();
    $c->set('a', 1);
    $c->set('b', 2);
    $c->flush();
    assertFalse($c->has('a'));
    assertFalse($c->has('b'));
});

// ─── ۲۰.۶ TTL ───
test('Cache: TTL منقضی می‌شود', function () {
    $c = makeCache();
    $c->set('short', 'val', 1);
    assertSame('val', $c->get('short'));
    sleep(2);
    assertSame('default', $c->get('short', 'default'));
});

// ─── ۲۰.۷ TTL بدون انقضا ───
test('Cache: TTL null = بدون انقضا', function () {
    $c = makeCache();
    $c->set('forever', 'val', null);
    sleep(1);
    assertSame('val', $c->get('forever'));
});

// ─── ۲۰.۸ ttl() ───
test('Cache: ttl() باقیمانده را می‌دهد', function () {
    $c = makeCache();
    $c->set('ttl_test', 'v', 100);
    $remain = $c->store()->ttl('ttl_test');
    assertTrue($remain > 90 && $remain <= 100);
});

// ─── ۲۰.۹ remember ───
test('Cache: remember فقط یک بار callback را صدا می‌زند', function () {
    $c = makeCache();
    $count = 0;
    $cb = function () use (&$count) { $count++; return 'computed'; };

    $v1 = $c->remember('key', $cb);
    $v2 = $c->remember('key', $cb);

    assertSame('computed', $v1);
    assertSame('computed', $v2);
    assertSame(1, $count);
});

// ─── ۲۰.۱۰ rememberForever ───
test('Cache: rememberForever', function () {
    $c = makeCache();
    $v = $c->rememberForever('forever', fn() => 'value');
    assertSame('value', $v);
    assertSame('value', $c->rememberForever('forever', fn() => 'other'));
});

// ─── ۲۰.۱۱ increment ───
test('Cache: increment', function () {
    $c = makeCache();
    assertSame(1, $c->store()->increment('counter'));
    assertSame(2, $c->store()->increment('counter'));
    assertSame(7, $c->store()->increment('counter', 5));
});

// ─── ۲۰.۱۲ decrement ───
test('Cache: decrement', function () {
    $c = makeCache();
    $c->store()->increment('counter', 10);
    assertSame(7, $c->store()->decrement('counter', 3));
});

// ─── ۲۰.۱۳ pull ───
test('Cache: pull می‌خواند و پاک می‌کند', function () {
    $c = makeCache();
    $c->set('pull_me', 'val');
    assertSame('val', $c->store()->pull('pull_me'));
    assertFalse($c->has('pull_me'));
});

// ─── ۲۰.۱۴ many ───
test('Cache: many چند کلید را می‌خواند', function () {
    $c = makeCache();
    $c->set('a', 1);
    $c->set('b', 2);
    $result = $c->store()->many(['a', 'b', 'c']);
    assertSame(1, $result['a']);
    assertSame(2, $result['b']);
    assertNull($result['c']);
});

// ─── ۲۰.۱۵ putMany ───
test('Cache: putMany چند کلید را ذخیره می‌کند', function () {
    $c = makeCache();
    $c->store()->putMany(['x' => 10, 'y' => 20], 60);
    assertSame(10, $c->get('x'));
    assertSame(20, $c->get('y'));
});

// ─── ۲۰.۱۶ forgetMany ───
test('Cache: forgetMany', function () {
    $c = makeCache();
    $c->set('a', 1);
    $c->set('b', 2);
    $c->store()->forgetMany(['a', 'b']);
    assertFalse($c->has('a'));
    assertFalse($c->has('b'));
});

// ─── ۲۰.۱۷ Tags ───
test('Cache: tags و flushTag', function () {
    $c = makeCache();

    $c->tags('users')->set('user:1', 'ali');
    $c->tags('users')->set('user:2', 'reza');
    $c->tags('posts')->set('post:1', 'title');

    assertTrue($c->has('user:1'));
    assertTrue($c->has('post:1'));

    $c->store()->flushTag('users');

    assertFalse($c->has('user:1'));
    assertFalse($c->has('user:2'));
    assertTrue($c->has('post:1'));
});

// ─── ۲۰.۱۸ warming ───
test('Cache: warm چند کلید را پیش‌بارگذاری می‌کند', function () {
    $c = makeCache();
    $result = $c->warm([
        'key1' => fn() => 'value1',
        'key2' => fn() => 'value2',
    ]);

    assertSame(2, count($result));
    assertSame('value1', $c->get('key1'));
    assertSame('value2', $c->get('key2'));
});

// ─── ۲۰.۱۹ ensure (فقط اگه نیست) ───
test('Cache: ensure فقط کلیدهای ناموجود را می‌سازد', function () {
    $c = makeCache();
    $c->set('exists', 'already');

    $c->ensure([
        'exists'  => fn() => 'should_not_change',
        'missing' => fn() => 'created',
    ]);

    assertSame('already', $c->get('exists'));
    assertSame('created', $c->get('missing'));
});

// ─── ۲۰.۲۰ ذخیره آرایه و object ───
test('Cache: آرایه و object', function () {
    $c = makeCache();
    $c->set('array', ['a' => 1, 'b' => 2]);
    $c->set('object', (object) ['name' => 'Ali']);

    assertSame(['a' => 1, 'b' => 2], $c->get('array'));
    assertSame('Ali', $c->get('object')->name);
});

// ─── ۲۰.۲۱ ذخیره null ───
test('Cache: ذخیره null', function () {
    $c = makeCache();
    $c->set('nullable', null);
    assertTrue($c->has('nullable'));
    assertNull($c->get('nullable', 'default'));
});

// ─── ۲۰.۲۲ file driver ───
test('Cache file: set و get', function () {
    $c = makeCache('file');
    $c->set('file_key', 'file_value');
    assertSame('file_value', $c->get('file_key'));
});

// ─── ۲۰.۲۳ file driver persistence ───
test('Cache file: persiste بین دو instance', function () {
    $path = sys_get_temp_dir() . '/omni_cache_persist_' . uniqid();

    $config = [
        'default' => 'file',
        'stores'  => [
            'file' => ['driver' => 'file', 'path' => $path, 'prefix' => ''],
        ],
    ];

    $c1 = new CacheManager($config);
    $c1->set('persist', 'value');

    $c2 = new CacheManager($config);
    assertSame('value', $c2->get('persist'));
});

report();