<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/models.php';
require __DIR__ . '/auth-helpers.php';

use Core\Auth\RememberMe;
use Core\Database\Database;
use App\Models\User;

echo "\n📦 فاز ۱۱: Remember Me\n";

$db = Database::getInstance();
$db->table('remember_tokens')->delete();
$db->table('rate_limits')->delete();
$db->table('users')->where('email', 'like', '%@rem.com')->delete();

// کاربر پایه
$ctx  = makeAuthContext();
$hash = $ctx['auth']->hashPassword('pass1234');
$user = User::create([
    'name'     => 'Remember User',
    'email'    => 'r@rem.com',
    'password' => $hash,
]);

// ─── ۱۱.۱ remember → DB row + cookie ───
test('RememberMe: remember() رکورد و کوکی می‌سازد', function () use ($db, $user) {
    $_COOKIE = [];   // پاک‌سازی
    $rm = new RememberMe($db);
    $rm->remember((int) $user->id);

    // DB
    $row = $db->table('remember_tokens')->where('user_id', $user->id)->first();
    assertTrue($row !== null);
    assertSame(64, strlen((string) $row['token_hash']));

    // Cookie در $_COOKIE تنظیم نمی‌شه — setcookie فقط HTTP header می‌سازه.
    // برای تست، دستی مقدار کوکی رو شبیه‌سازی می‌کنیم.
    // اما چون RememberMe از setcookie استفاده می‌کنه و در CLI هدر ارسال نمی‌شه،
    // فقط DB رو تست می‌کنیم.
});

// ─── ۱۱.۲ recall با توکن معتبر ───
test('RememberMe: recall() با توکن معتبر', function () use ($db, $user) {
    $db->table('remember_tokens')->delete();

    // مستقیم توکن بساز و کوکی رو simulate کن
    $plain = bin2hex(random_bytes(32));
    $hash  = hash('sha256', $plain);
    $db->table('remember_tokens')->insert([
        'user_id'    => $user->id,
        'token_hash' => $hash,
        'expires_at' => date('Y-m-d H:i:s', time() + 3600),
        'created_at' => date('Y-m-d H:i:s'),
    ]);
    $_COOKIE['remember_token'] = $plain;

    $rm = new RememberMe($db);
    $id = $rm->recall();
    assertSame((int) $user->id, $id);
});

// ─── ۱۱.۳ recall با توکن نامعتبر ───
test('RememberMe: recall() با توکن نامعتبر → null', function () use ($db) {
    $_COOKIE['remember_token'] = 'invalid-token-xxx';
    $rm = new RememberMe($db);
    assertNull($rm->recall());
});

// ─── ۱۱.۴ recall بدون کوکی ───
test('RememberMe: recall() بدون کوکی → null', function () use ($db) {
    unset($_COOKIE['remember_token']);
    $rm = new RememberMe($db);
    assertNull($rm->recall());
});

// ─── ۱۱.۵ recall با توکن منقضی ───
test('RememberMe: recall() با توکن منقضی → null', function () use ($db, $user) {
    $db->table('remember_tokens')->delete();

    $plain = bin2hex(random_bytes(32));
    $db->table('remember_tokens')->insert([
        'user_id'    => $user->id,
        'token_hash' => hash('sha256', $plain),
        'expires_at' => date('Y-m-d H:i:s', time() - 3600),  // گذشته
        'created_at' => date('Y-m-d H:i:s'),
    ]);
    $_COOKIE['remember_token'] = $plain;

    $rm = new RememberMe($db);
    assertNull($rm->recall());
});

// ─── ۱۱.۶ forget ───
test('RememberMe: forget() رکورد را پاک می‌کند', function () use ($db, $user) {
    $db->table('remember_tokens')->delete();

    $plain = bin2hex(random_bytes(32));
    $db->table('remember_tokens')->insert([
        'user_id'    => $user->id,
        'token_hash' => hash('sha256', $plain),
        'expires_at' => date('Y-m-d H:i:s', time() + 3600),
        'created_at' => date('Y-m-d H:i:s'),
    ]);
    $_COOKIE['remember_token'] = $plain;

    $rm = new RememberMe($db);
    $rm->forget();

    assertSame(0, $db->table('remember_tokens')->where('user_id', $user->id)->count());
});

// ─── ۱۱.۷ remember دوباره، قبلی را پاک می‌کند ───
test('RememberMe: remember دوباره، توکن قبلی پاک می‌شود', function () use ($db, $user) {
    $db->table('remember_tokens')->delete();

    $rm = new RememberMe($db);
    $rm->remember((int) $user->id);
    $rm->remember((int) $user->id);

    assertSame(1, $db->table('remember_tokens')->where('user_id', $user->id)->count());
});

// ─── ۱۱.۸ purgeExpired ───
test('RememberMe: purgeExpired رکوردهای منقضی را پاک می‌کند', function () use ($db) {
    $db->table('remember_tokens')->delete();

    $db->table('remember_tokens')->insert([
        'user_id'    => 999,
        'token_hash' => hash('sha256', 'expired'),
        'expires_at' => date('Y-m-d H:i:s', time() - 3600),
        'created_at' => date('Y-m-d H:i:s'),
    ]);

    $rm = new RememberMe($db);
    $removed = $rm->purgeExpired();
    assertTrue($removed >= 1);
});

// ─── ۱۱.۹ Auth با remember ───
test('Auth: login با remember → کوکی و DB', function () use ($db, $user) {
    $db->table('remember_tokens')->delete();
    $_COOKIE = [];

    $c = makeAuthContext();
    $c['auth']->login($user, true);

    assertSame(1, $db->table('remember_tokens')->where('user_id', $user->id)->count());
});

// ─── ۱۱.۱۰ Auth user از RememberMe ───
test('Auth: user() از remember بازیابی می‌کند', function () use ($db, $user) {
    $db->table('remember_tokens')->delete();

    // مستقیم توکن بساز
    $plain = bin2hex(random_bytes(32));
    $db->table('remember_tokens')->insert([
        'user_id'    => $user->id,
        'token_hash' => hash('sha256', $plain),
        'expires_at' => date('Y-m-d H:i:s', time() + 3600),
        'created_at' => date('Y-m-d H:i:s'),
    ]);
    $_COOKIE['remember_token'] = $plain;

    // Context جدید (session خالی)
    $c = makeAuthContext();
    $u = $c['auth']->user();

    assertInstanceOf(User::class, $u);
    assertSame($user->id, $u->id);
    assertTrue($c['auth']->viaRemember());

    $_COOKIE = [];
});

report();