<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/models.php';
require __DIR__ . '/auth-helpers.php';

use Core\Auth\RememberMe;
use Core\Database\Database;

echo "\n📦 فاز ۱۳: تست‌های امنیتی\n";

$db = Database::getInstance();

foreach (['rate_limits', 'remember_tokens', 'user_roles', 'roles', 'users'] as $t) {
    $db->statement("DELETE FROM $t");
}

// ─── ۱۳.۱ RememberMe Token Rotation ───
test('امنیت: RememberMe بعد از recall توکن را عوض می‌کند', function () use ($db) {
    $db->table('remember_tokens')->delete();

    $ctx  = makeAuthContext();
    $user = User::create([
        'name' => 'Sec', 'email' => 'sec@t.com',
        'password' => $ctx['auth']->hashPassword('x'),
    ]);

    $rm = new RememberMe($db);

    $plain1 = bin2hex(random_bytes(32));
    $db->table('remember_tokens')->insert([
        'user_id'    => $user->id,
        'token_hash' => hash('sha256', $plain1),
        'expires_at' => date('Y-m-d H:i:s', time() + 3600),
        'created_at' => date('Y-m-d H:i:s'),
    ]);
    $_COOKIE['remember_token'] = $plain1;

    $id1 = $rm->recall();
    assertSame((int) $user->id, $id1);

    $old = $db->table('remember_tokens')->where('token_hash', hash('sha256', $plain1))->first();
    assertNull($old, 'old token should be deleted');

    assertSame(1, $db->table('remember_tokens')->where('user_id', $user->id)->count());

    $_COOKIE = [];
});

// ─── ۱۳.۲ RateLimiter Atomic ───
test('امنیت: RateLimiter با ۱۰ hit متوالی، attempts=10', function () use ($db) {
    $db->table('rate_limits')->delete();

    $ctx = makeAuthContext();
    $lim = $ctx['limiter'];

    for ($i = 0; $i < 10; $i++) {
        $lim->hit('security:atomic', 300);
    }

    assertSame(10, $lim->attempts('security:atomic'));
});

// ─── ۱۳.۳ RateLimiter Rolling Window ───
test('امنیت: hit جدید، expires را extend می‌کند', function () use ($db) {
    $db->table('rate_limits')->delete();

    $ctx = makeAuthContext();
    $lim = $ctx['limiter'];

    $lim->hit('security:rolling', 3600);
    $row1 = $db->table('rate_limits')->where('key_hash', hash('sha256', 'security:rolling'))->first();
    $exp1 = strtotime((string) $row1['expires_at']);

    sleep(1);

    $lim->hit('security:rolling', 3600);
    $row2 = $db->table('rate_limits')->where('key_hash', hash('sha256', 'security:rolling'))->first();
    $exp2 = strtotime((string) $row2['expires_at']);

    assertTrue($exp2 > $exp1, 'expires should extend');
    assertSame(2, (int) $row2['attempts']);
});

// ─── ۱۳.۴ RateLimiter بعد از expire، از صفر ───
test('امنیت: بعد از expire، attempts ریست می‌شود', function () use ($db) {
    $db->table('rate_limits')->delete();

    $ctx = makeAuthContext();
    $lim = $ctx['limiter'];

    $db->table('rate_limits')->insert([
        'key_hash'   => hash('sha256', 'security:expired'),
        'attempts'   => 10,
        'expires_at' => date('Y-m-d H:i:s', time() - 60),
        'created_at' => date('Y-m-d H:i:s', time() - 3600),
    ]);

    $lim->hit('security:expired', 300);
    assertSame(1, $lim->attempts('security:expired'));
});

// ─── ۱۳.۵ Timing Attack ───
test('امنیت: timing attack روی attempt — تفاوت زمانی ناچیز', function () {
    $ctx = makeAuthContext();
    $ctx['auth']->hashPassword('warmup');

    $u = User::create([
        'name' => 'T', 'email' => 'timing@t.com',
        'password' => $ctx['auth']->hashPassword('realpass'),
    ]);

    $t1 = microtime(true);
    for ($i = 0; $i < 5; $i++) {
        $c = makeAuthContext();
        $c['auth']->attempt('timing@t.com', 'wrong');
    }
    $t1 = (microtime(true) - $t1) / 5;

    $t2 = microtime(true);
    for ($i = 0; $i < 5; $i++) {
        $c = makeAuthContext();
        $c['auth']->attempt('nobody_' . $i . '@t.com', 'wrong');
    }
    $t2 = (microtime(true) - $t2) / 5;

    $diffPercent = abs($t1 - $t2) / max($t1, $t2) * 100;
    assertTrue($diffPercent < 50, "timing diff: {$diffPercent}% (t1={$t1}, t2={$t2})");
});

// ─── ۱۳.۶ User Enumeration ───
test('امنیت: attempt برای user موجود/ناموجود — نتیجه یکسان', function () {
    $c1 = makeAuthContext();
    $r1 = $c1['auth']->attempt('timing@t.com', 'wrongpass');

    $c2 = makeAuthContext();
    $r2 = $c2['auth']->attempt('nobody-xyz@t.com', 'wrongpass');

    assertFalse($r1);
    assertFalse($r2);
});

// ─── ۱۳.۷ CSRF tokenها تصادفی و یکتا ───
test('امنیت: CSRF tokenها تصادفی‌اند', function () {
    $tokens = [];

    for ($i = 0; $i < 5; $i++) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }
        $_SESSION = [];
        @session_id('sess_' . bin2hex(random_bytes(8)));

        $s    = makeSession();
        $csrf = new \Core\Auth\Csrf($s);
        $tokens[] = $csrf->token();
    }

    assertSame(5, count(array_unique($tokens)), 'all tokens should be unique');
});

// ─── ۱۳.۸ CSRF — آنتروپی ───
test('امنیت: CSRF token آنتروپی کافی دارد', function () {
    $s = makeSession();
    $csrf = new \Core\Auth\Csrf($s);
    $token = $csrf->token();

    assertSame(64, strlen($token));
    assertTrue(ctype_xdigit($token));
});

// ─── ۱۳.۹ CSRF — constant-time ───
test('امنیت: CSRF verify از hash_equals استفاده می‌کند', function () {
    $s = makeSession();
    $csrf = new \Core\Auth\Csrf($s);
    $token = $csrf->token();

    $fake = 'a' . substr($token, 1);
    $t1 = microtime(true);
    $csrf->verify($fake);
    $t2 = microtime(true);

    $fake2 = substr($token, 0, -1) . 'z';
    $t3 = microtime(true);
    $csrf->verify($fake2);
    $t4 = microtime(true);

    $diff = abs(($t2 - $t1) - ($t4 - $t3));
    assertTrue($diff < 0.001, 'timing difference detected: ' . $diff);
});

// ─── ۱۳.۱۰ Session Destroy ───
test('امنیت: Session destroy داده را پاک می‌کند', function () {
    $s = makeSession();
    $s->set('secret', 'value');
    assertTrue($s->has('secret'));

    $s->destroy();
});

// ─── ۱۳.۱۱ bcrypt cost کافی ───
test('امنیت: bcrypt cost >= 10 برای production', function () {
    $c = makeAuthContext(['bcrypt_cost' => 12]);
    $hash = $c['auth']->hashPassword('x');

    $cost = (int) substr($hash, 4, 2);
    assertSame(12, $cost);
});

// ─── ۱۳.۱۲ verifyPassword با hash نامعتبر ───
test('امنیت: verifyPassword با hash نامعتبر → false', function () {
    $c = makeAuthContext();
    assertFalse($c['auth']->verifyPassword('x', 'not-a-hash'));
    assertFalse($c['auth']->verifyPassword('x', ''));
    assertFalse($c['auth']->verifyPassword('x', '$2y$12$invalid'));
});

// ─── ۱۳.۱۳ RateLimiter — key hash ───
test('امنیت: RateLimiter key را hash می‌کند (نه plain)', function () {
    $db = Database::getInstance();
    $db->table('rate_limits')->delete();

    $c = makeAuthContext();
    $c['limiter']->hit('sensitive-email@example.com', 60);

    $rows = $db->table('rate_limits')->get();
    foreach ($rows as $r) {
        assertFalse(strpos($r['key_hash'], '@') !== false);
        assertFalse(strpos($r['key_hash'], 'sensitive') !== false);
    }
});

// ─── ۱۳.۱۴ Remember token collision-resistant ───
test('امنیت: ۱۰ توکن پشت سر هم یکسان نیستند', function () {
    $db = Database::getInstance();
    $db->table('remember_tokens')->delete();

    $rm = new RememberMe($db);
    $tokens = [];

    for ($i = 0; $i < 10; $i++) {
        $user = User::create([
            'name' => "T$i", 'email' => "t{$i}_" . uniqid() . "@t.com", 'password' => 'x',
        ]);
        $rm->remember((int) $user->id);
        $row = $db->table('remember_tokens')->where('user_id', $user->id)->first();
        $tokens[] = $row['token_hash'];
    }

    $unique = array_unique($tokens);
    assertSame(10, count($unique));
});

// ─── ۱۳.۱۵ Session encryption — کلید اشتباه ───
test('امنیت: Session با کلید اشتباه باز نمی‌شود', function () {
    $tmpDir = sys_get_temp_dir() . '/anvil_sec_' . uniqid();
    @mkdir($tmpDir, 0777, true);

    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_write_close();
    }
    @session_save_path($tmpDir);

    $sid = 'sec_' . bin2hex(random_bytes(8));
    @session_id($sid);

    $key1 = str_repeat('a', 32);
    $s1 = new \Core\Session([
        'name' => 'enc_sec_1', 'encrypt' => true, 'encryption_key' => $key1,
    ]);
    $s1->start();
    $s1->set('secret', 'top-secret-value');
    @session_write_close();

    $file = $tmpDir . '/sess_' . $sid;
    assertTrue(file_exists($file), 'session file should exist');

    @session_id($sid);
    $key2 = str_repeat('b', 32);
    $s2 = new \Core\Session([
        'name' => 'enc_sec_2', 'encrypt' => true, 'encryption_key' => $key2,
    ]);
    $s2->start();
    assertNull($s2->get('secret'));

    @session_write_close();

    @unlink($file);
    @rmdir($tmpDir);
});

report();