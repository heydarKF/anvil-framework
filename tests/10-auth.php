<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/models.php';
require __DIR__ . '/auth-helpers.php';

use Core\Database\Database;
use App\Models\User;

echo "\n📦 فاز ۱۰: Auth\n";

$db = Database::getInstance();

// پاک‌سازی
foreach (['rate_limits', 'remember_tokens', 'user_roles', 'roles', 'users'] as $t) {
    $db->statement("DELETE FROM $t");
}

// کاربر پایه
$ctx = makeAuthContext();
$hash = $ctx['auth']->hashPassword('correct-horse');

$user = User::create([
    'name'     => 'Test User',
    'email'    => 'test@auth.com',
    'password' => $hash,
    'is_active'=> true,
]);

// ─── ۱۰.۱ attempt موفق ───
test('Auth: attempt با اطلاعات درست → true', function () use ($ctx) {
    $ok = $ctx['auth']->attempt('test@auth.com', 'correct-horse');
    assertTrue($ok);
    assertTrue($ctx['auth']->check());
});

// ─── ۱۰.۲ check و user بعد از login ───
test('Auth: user() و id() بعد از login', function () use ($ctx, $user) {
    assertInstanceOf(User::class, $ctx['auth']->user());
    assertSame($user->id, $ctx['auth']->id());
});

// ─── ۱۰.۳ guest قبل از login ───
test('Auth: guest() قبل از login', function () {
    $freshCtx = makeAuthContext();
    assertTrue($freshCtx['auth']->guest());
    assertFalse($freshCtx['auth']->check());
});

// ─── ۱۰.۴ attempt با رمز غلط ───
test('Auth: attempt با رمز غلط → false', function () {
    $c = makeAuthContext();
    assertFalse($c['auth']->attempt('test@auth.com', 'wrong'));
    assertTrue($c['auth']->guest());
});

// ─── ۱۰.۵ attempt با ایمیل ناموجود ───
test('Auth: attempt با ایمیل ناموجود → false', function () {
    $c = makeAuthContext();
    assertFalse($c['auth']->attempt('nobody@nowhere.com', 'x'));
});

// ─── ۱۰.۶ Rate Limit روی login ───
test('Auth: بعد از ۳ تلاش ناموفق، قفل می‌شود', function () use ($ctx) {
    $c = makeAuthContext(['max_attempts' => 3, 'decay' => 60]);
    $db = Database::getInstance();
    $db->table('rate_limits')->delete();

    // ۳ تلاش ناموفق
    assertFalse($c['auth']->attempt('test@auth.com', 'wrong1'));
    assertFalse($c['auth']->attempt('test@auth.com', 'wrong2'));
    assertFalse($c['auth']->attempt('test@auth.com', 'wrong3'));

    // الان باید قفل باشه — حتی با رمز درست
    assertFalse($c['auth']->attempt('test@auth.com', 'correct-horse'));
});

// ─── ۱۰.۷ موفقیت rate limit را پاک می‌کند ───
test('Auth: attempt موفق rate limit را پاک می‌کند', function () {
    $db = Database::getInstance();
    $db->table('rate_limits')->delete();

    $c = makeAuthContext(['max_attempts' => 5, 'decay' => 60]);

    // ۲ تلاش ناموفق
    $c['auth']->attempt('test@auth.com', 'wrong');
    $c['auth']->attempt('test@auth.com', 'wrong');

    // موفق
    assertTrue($c['auth']->attempt('test@auth.com', 'correct-horse'));

    // الان rate limit پاک شده
    assertSame(0, $c['limiter']->attempts('login:test@auth.com'));
});

// ─── ۱۰.۸ logout ───
test('Auth: logout کاربر را پاک می‌کند', function () use ($ctx) {
    // اول login
    $ctx['auth']->attempt('test@auth.com', 'correct-horse');
    assertTrue($ctx['auth']->check());

    $ctx['auth']->logout();
    assertTrue($ctx['auth']->guest());
});

// ─── ۱۰.۹ loginUsingId ───
test('Auth: loginUsingId کار می‌کند', function () use ($user) {
    $c = makeAuthContext();
    $ok = $c['auth']->loginUsingId($user->id);
    assertTrue($ok);
    assertSame($user->id, $c['auth']->id());
});

// ─── ۱۰.۱۰ loginUsingId با id ناموجود ───
test('Auth: loginUsingId با id ناموجود → false', function () {
    $c = makeAuthContext();
    assertFalse($c['auth']->loginUsingId(999999));
});

// ─── ۱۰.۱۱ needsRehash ───
test('Auth: needsRehash برای cost پایین', function () {
    // یه Auth با cost بالاتر برای این تست
    $c = makeAuthContext(['bcrypt_cost' => 12]);

    $lowCostHash = password_hash('x', PASSWORD_BCRYPT, ['cost' => 4]);
    assertTrue($c['auth']->needsRehash($lowCostHash));

    $sameCostHash = password_hash('x', PASSWORD_BCRYPT, ['cost' => 12]);
    assertFalse($c['auth']->needsRehash($sameCostHash));
});

// ─── ۱۰.۱۲ validateCredentials ───
test('Auth: validateCredentials بدون login', function () use ($ctx) {
    $u = $ctx['auth']->validateCredentials('test@auth.com', 'correct-horse');
    assertInstanceOf(User::class, $u);

    $bad = $ctx['auth']->validateCredentials('test@auth.com', 'wrong');
    assertNull($bad);
});

report();