<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/models.php';
require __DIR__ . '/auth-helpers.php';

use Core\Session;
use Core\Auth\Csrf;

echo "\n📦 فاز ۹: Session + CSRF\n";

// ─── ۹.۱ set/get ───
test('Session: set/get ساده', function () {
    $s = makeSession();
    $s->set('key1', 'value1');
    assertSame('value1', $s->get('key1'));
    assertSame('default', $s->get('missing', 'default'));
});

// ─── ۹.۲ has/forget ───
test('Session: has و forget', function () {
    $s = makeSession();
    $s->set('k', 'v');
    assertTrue($s->has('k'));
    $s->forget('k');
    assertFalse($s->has('k'));
});

// ─── ۹.۳ Flash ───
test('Session: flash یکبار مصرف است', function () {
    $s = makeSession();
    $s->flash('msg', 'سلام');
    assertSame('سلام', $s->getFlash('msg'));
    assertNull($s->getFlash('msg'));   // ← بار دوم پاک شده
});

// ─── ۹.۴ flush ───
test('Session: flush همه را پاک می‌کند', function () {
    $s = makeSession();
    $s->set('a', 1);
    $s->set('b', 2);
    $s->flush();
    assertNull($s->get('a'));
    assertNull($s->get('b'));
});

// ─── ۹.۵ regenerate داده را حفظ می‌کند ───
test('Session: regenerate داده را نگه می‌دارد', function () {
    $s = makeSession();
    $s->set('keep', 'me');
    $s->set('other', 'value');

    $s->regenerate();

    assertSame('me', $s->get('keep'));
    assertSame('value', $s->get('other'));

    // تو CLI، session_regenerate_id نامطمئن است — ID رو فقط تو HTTP چک می‌کنیم
    if (PHP_SAPI !== 'cli') {
        assertTrue(session_id() !== '');
    }
});

// ─── ۹.۶ CSRF token ───
test('CSRF: token تولید و پایدار است', function () {
    $s = makeSession();
    $csrf = new Csrf($s);
    $t1 = $csrf->token();
    $t2 = $csrf->token();
    assertTrue(strlen($t1) === 64);   // 32 bytes hex
    assertSame($t1, $t2);
});

// ─── ۹.۷ CSRF verify ───
test('CSRF: verify درست کار می‌کند', function () {
    $s = makeSession();
    $csrf = new Csrf($s);
    $t = $csrf->token();
    assertTrue($csrf->verify($t));
    assertFalse($csrf->verify('wrong-token'));
    assertFalse($csrf->verify(null));
    assertFalse($csrf->verify(''));
});

// ─── ۹.۸ CSRF rotate ───
test('CSRF: rotate توکن را عوض می‌کند', function () {
    $s = makeSession();
    $csrf = new Csrf($s);
    $old = $csrf->token();
    $new = $csrf->rotate();
    assertTrue($old !== $new);
    assertTrue($csrf->verify($new));
    assertFalse($csrf->verify($old));
});

// ─── ۹.۹ Session Encryption ───
test('Session: رمزنگاری روی فایل اعمال می‌شود', function () {
    $key     = str_repeat('a', 32);
    $tmpDir  = sys_get_temp_dir() . '/anvil_sess_' . uniqid();
    @mkdir($tmpDir, 0777, true);

    // پاک‌سازی session قبلی
    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_write_close();
    }

    $sid = 'sess_' . bin2hex(random_bytes(8));
    @session_id($sid);
    @session_save_path($tmpDir);

    $secretValue = 'plainsecret_' . uniqid();

    $s = new Session([
        'name'           => 'test_enc_' . uniqid(),
        'encrypt'        => true,
        'encryption_key' => $key,
    ]);
    $s->start();
    $s->set('secret', $secretValue);

    @session_write_close();

    // فایل را بخوان
    $file = $tmpDir . '/sess_' . $sid;
    assertTrue(file_exists($file), "file not found: $file");

    $raw = file_get_contents($file);
    assertFalse(strpos($raw, $secretValue) !== false, 'plaintext found in session file');

    // پاک‌سازی
    @unlink($file);
    @rmdir($tmpDir);
});

report();