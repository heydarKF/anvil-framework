<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/models.php';

use Core\Database\Database;

echo "\n📦 فاز ۵: Events\n";

$db = Database::getInstance();

foreach (['user_roles', 'comments', 'posts', 'profiles', 'roles', 'users'] as $t) {
    $db->statement("DELETE FROM $t");
}

// ─── ۵.۱ creating جلوی insert را می‌گیرد ───
test('Event creating: return false جلوی ساخت', function () {
    User::on('creating', function (User $u) {
        if ($u->email === 'blocked@test.com') return false;
        return true;
    });

    User::create(['name' => 'X', 'email' => 'blocked@test.com', 'password' => 'x']);
    assertFalse(User::where('email', 'blocked@test.com')->exists());
});

// ─── ۵.۲ created شلیک می‌شود ───
test('Event created: بعد از ساخت شلیک می‌شود', function () {
    $called = false;
    $captured = null;

    User::on('created', function (User $u) use (&$called, &$captured) {
        $called = true;
        $captured = $u->email;
    });

    User::create(['name' => 'C1', 'email' => 'created@test.com', 'password' => 'x']);
    assertTrue($called);
    assertSame('created@test.com', $captured);
});

// ─── ۵.۳ updating جلوی تغییر ───
test('Event updating: return false جلوی update', function () {
    $u = User::create(['name' => 'U1', 'email' => 'u1@test.com', 'password' => 'x']);

    User::on('updating', function (User $u) {
        if ($u->name === 'BLOCKED_NAME') return false;
        return true;
    });

    $u->name = 'BLOCKED_NAME';
    $u->save();

    assertSame('U1', User::find($u->id)->name);
});

// ─── ۵.۴ updated بعد از تغییر ───
test('Event updated: بعد از update شلیک', function () {
    $u = User::create(['name' => 'U2', 'email' => 'u2@test.com', 'password' => 'x']);

    $called = false;
    User::on('updated', function (User $u) use (&$called) {
        $called = true;
    });

    $u->name = 'U2-NEW';
    $u->save();
    assertTrue($called);
    assertSame('U2-NEW', User::find($u->id)->name);
});

// ─── ۵.۵ deleting جلوی حذف ───
test('Event deleting: return false جلوی حذف', function () {
    $u = User::create(['name' => 'D1', 'email' => 'd1@test.com', 'password' => 'x']);

    User::on('deleting', function (User $u) {
        if ($u->name === 'D1') return false;
        return true;
    });

    $result = $u->delete();
    assertFalse($result);
    assertTrue(User::find($u->id) !== null);
});

// ─── ۵.۶ deleted بعد از حذف ───
test('Event deleted: بعد از حذف شلیک', function () {
    $u = User::create(['name' => 'D2', 'email' => 'd2@test.com', 'password' => 'x']);

    $called = false;
    $id = $u->id;
    User::on('deleted', function (User $u) use (&$called) {
        $called = true;
    });

    $u->delete();
    assertTrue($called);
    assertNull(User::find($id));
});

// ─── ۵.۷ ترتیب شلیک: creating → created ───
test('ترتیب: creating قبل از created', function () {
    $order = [];
    $email = 'order@test.com';

    User::on('creating', function (User $u) use (&$order, $email) {
        if ($u->email === $email) $order[] = 'creating';
        return true;
    });
    User::on('created', function (User $u) use (&$order, $email) {
        if ($u->email === $email) $order[] = 'created';
    });

    User::create(['name' => 'O1', 'email' => $email, 'password' => 'x']);

    assertSame(['creating', 'created'], $order);
});

// ─── ۵.۸ چند listener برای یک event ───
test('چند listener: همه اجرا می‌شوند', function () {
    $emails = [];
    $email = 'multi@test.com';

    User::on('created', function (User $u) use (&$emails, $email) {
        if ($u->email === $email) $emails[] = 1;
    });
    User::on('created', function (User $u) use (&$emails, $email) {
        if ($u->email === $email) $emails[] = 2;
    });
    User::on('created', function (User $u) use (&$emails, $email) {
        if ($u->email === $email) $emails[] = 3;
    });

    User::create(['name' => 'M1', 'email' => $email, 'password' => 'x']);

    assertCount(3, $emails);
    assertSame([1, 2, 3], $emails);
});

// ─── ۵.۹ listener اول false → بقیه اجرا نمی‌شوند ───
test('Listener false: بقیه listenerها اجرا نمی‌شوند', function () {
    $emails = [];
    $email = 'stop@test.com';

    User::on('creating', function (User $u) use (&$emails, $email) {
        if ($u->email === $email) {
            $emails[] = 'first-false';
            return false;
        }
        return true;
    });
    User::on('creating', function (User $u) use (&$emails, $email) {
        if ($u->email === $email) $emails[] = 'second';
        return true;
    });

    User::create(['name' => 'S1', 'email' => $email, 'password' => 'x']);

    assertSame(['first-false'], $emails);
    assertFalse(User::where('email', $email)->exists());
});

// ─── ۵.۱۰ Bulk update رویداد نمی‌دهد ───
test('Bulk update: رویداد شلیک نمی‌شود', function () {
    $u = User::create(['name' => 'B1', 'email' => 'b1@test.com', 'password' => 'x']);

    $called = false;
    User::on('updated', function (User $u) use (&$called) {
        $called = true;
    });

    User::where('id', $u->id)->update(['name' => 'BULK']);
    assertFalse($called);
    assertSame('BULK', User::find($u->id)->name);
});

// ─── ۵.۱۱ Bulk delete رویداد نمی‌دهد ───
test('Bulk delete: رویداد شلیک نمی‌شود', function () {
    $u = User::create(['name' => 'B2', 'email' => 'b2@test.com', 'password' => 'x']);

    $called = false;
    User::on('deleted', function (User $u) use (&$called) {
        $called = true;
    });

    User::where('id', $u->id)->delete();
    assertFalse($called);
});

// ─── ۵.۱۲ refresh رویداد نمی‌دهد ───
test('Refresh: رویداد updating/deleting شلیک نمی‌کند', function () {
    $u = User::create(['name' => 'R1', 'email' => 'r1@test.com', 'password' => 'x']);

    $called = false;
    User::on('updated', function (User $u) use (&$called) {
        $called = true;
    });

    $u->refresh();
    assertFalse($called);
});

report();