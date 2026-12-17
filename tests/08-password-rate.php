<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/models.php';
require __DIR__ . '/auth-helpers.php';

echo "\n📦 فاز ۸: Password + Rate Limiter\n";

$ctx = makeAuthContext();
$db  = $ctx['db'];

$db->table('rate_limits')->delete();

// ─── ۸.۱ hashPassword ───
test('Password: hashPassword رشته bcrypt برمی‌گرداند', function () use ($ctx) {
    $hash = $ctx['auth']->hashPassword('secret123');
    assertTrue(str_starts_with($hash, '$2y$'));
    assertTrue(strlen($hash) === 60);
});

// ─── ۸.۲ verifyPassword ───
test('Password: verifyPassword درست کار می‌کند', function () use ($ctx) {
    $hash = $ctx['auth']->hashPassword('secret123');
    assertTrue($ctx['auth']->verifyPassword('secret123', $hash));
    assertFalse($ctx['auth']->verifyPassword('wrong', $hash));
});

// ─── ۸.۳ hash تصادفی است ───
test('Password: دو hash برای یک رمز متفاوت‌اند', function () use ($ctx) {
    $h1 = $ctx['auth']->hashPassword('abc');
    $h2 = $ctx['auth']->hashPassword('abc');
    assertTrue($h1 !== $h2);
});

// ─── ۸.۴ RateLimiter::hit ───
test('RateLimiter: hit attempts را زیاد می‌کند', function () use ($ctx) {
    $lim = $ctx['limiter'];
    $lim->clear('test:key1');
    assertSame(0, $lim->attempts('test:key1'));

    $lim->hit('test:key1', 60);
    assertSame(1, $lim->attempts('test:key1'));

    $lim->hit('test:key1', 60);
    assertSame(2, $lim->attempts('test:key1'));
});

// ─── ۸.۵ tooManyAttempts ───
test('RateLimiter: tooManyAttempts بعد از حد', function () use ($ctx) {
    $lim = $ctx['limiter'];
    $lim->clear('test:key2');

    assertFalse($lim->tooManyAttempts('test:key2', 3, 60));
    $lim->hit('test:key2', 60);
    $lim->hit('test:key2', 60);
    assertFalse($lim->tooManyAttempts('test:key2', 3, 60));
    $lim->hit('test:key2', 60);
    assertTrue($lim->tooManyAttempts('test:key2', 3, 60));
});

// ─── ۸.۶ clear ───
test('RateLimiter: clear همه چیز را پاک می‌کند', function () use ($ctx) {
    $lim = $ctx['limiter'];
    $lim->hit('test:key3', 60);
    $lim->hit('test:key3', 60);
    $lim->clear('test:key3');
    assertSame(0, $lim->attempts('test:key3'));
});

// ─── ۸.۷ availableIn ───
test('RateLimiter: availableIn مقدار باقیمانده را می‌دهد', function () use ($ctx) {
    $lim = $ctx['limiter'];
    $lim->clear('test:key4');
    $lim->hit('test:key4', 100);
    $remain = $lim->availableIn('test:key4');
    assertTrue($remain > 90 && $remain <= 100);
});

// ─── ۸.۸ purgeExpired ───
test('RateLimiter: purgeExpired رکوردهای منقضی را پاک می‌کند', function () use ($ctx) {
    $lim = $ctx['limiter'];
    $db  = $ctx['db'];

    // دستی یه رکورد با expires_at گذشته بساز
    $db->table('rate_limits')->insert([
        'key_hash'   => hash('sha256', 'test:expired'),
        'attempts'   => 5,
        'expires_at' => date('Y-m-d H:i:s', time() - 3600),
        'created_at' => date('Y-m-d H:i:s', time() - 7200),
    ]);

    $before = $db->table('rate_limits')->count();
    $removed = $lim->purgeExpired();
    $after = $db->table('rate_limits')->count();

    assertTrue($removed >= 1);
    assertTrue($after < $before);
});

report();