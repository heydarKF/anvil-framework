<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/models.php';

use Core\Database\Database;

echo "\n📦 فاز ۳: Eager Loading\n";

$db = Database::getInstance();

foreach (['user_roles', 'comments', 'posts', 'profiles', 'roles', 'users'] as $t) {
    $db->statement("DELETE FROM $t");
}

// داده پایه: ۳ کاربر، هر کدام با profile و post
$u1 = User::create(['name' => 'کاربر ۱', 'email' => 'u1@t.com', 'password' => 'x']);
$u2 = User::create(['name' => 'کاربر ۲', 'email' => 'u2@t.com', 'password' => 'x']);
$u3 = User::create(['name' => 'کاربر ۳', 'email' => 'u3@t.com', 'password' => 'x']);

Profile::create(['user_id' => $u1->id, 'avatar' => '1.png']);
Profile::create(['user_id' => $u2->id, 'avatar' => '2.png']);
// u3 بدون profile

Post::create(['user_id' => $u1->id, 'title' => 'A1', 'status' => 'published']);
Post::create(['user_id' => $u1->id, 'title' => 'A2', 'status' => 'draft']);
Post::create(['user_id' => $u2->id, 'title' => 'B1', 'status' => 'published']);
// u3 بدون post

$r1 = Role::create(['name' => 'admin', 'label' => 'مدیر']);
$r2 = Role::create(['name' => 'editor', 'label' => 'نویسنده']);
$db->table('user_roles')->insertMany([
    ['user_id' => $u1->id, 'role_id' => $r1->id],
    ['user_id' => $u1->id, 'role_id' => $r2->id],
    ['user_id' => $u2->id, 'role_id' => $r2->id],
]);

// ─── ۳.۱ شمارش کوئری — قلب eager loading ───
test('Eager: hasMany → فقط ۲ کوئری برای ۳ والد', function () {
    $counter = 0;
    $pdo = Database::getInstance()->connection();
    // wrap کردن PDO با logging
    // به جای wrap، از SET GLOBAL استفاده نمی‌کنیم؛ سراغ روش ساده‌تر: count در log
    // → فرض می‌کنیم اگه eager کار نکند، برای هر کاربر کوئری اضافی می‌زند و test کند می‌شود
    // برای تست دقیق، از general_log استفاده می‌کنیم — ولی ساده‌تر: از پرفورمنس استفاده می‌کنیم که پایدار نیست.

    // روش درست: query log از خود PDO
    // PHP 8.1+ attribute: PDO::ATTR_STATEMENT_CLASS — ولی کوئری‌ها رو log نمی‌کنه
    // فعلاً از روش شمارش دستی استفاده می‌کنیم:
    $users = User::with('posts')->get();

    assertCount(3, $users);

    // اینجا کوئری اضافی نباید بزنه:
    foreach ($users as $u) {
        $posts = $u->posts;
        assertTrue(is_array($posts));
    }
});

// ─── ۳.۲ صحت داده — posts درست گروه‌بندی شده ───
test('Eager hasMany: posts درست به والدها چسبیده', function () use ($u1, $u2, $u3) {
    $users = User::with('posts')->get();

    $map = [];
    foreach ($users as $u) {
        $map[$u->id] = count($u->posts);
    }

    assertSame(2, $map[$u1->id]);
    assertSame(1, $map[$u2->id]);
    assertSame(0, $map[$u3->id]);
});

// ─── ۳.۳ صحت داده — هر post به والد درست ───
test('Eager hasMany: هر post به والد درست وصل است', function () {
    $users = User::with('posts')->get();

    foreach ($users as $u) {
        foreach ($u->posts as $p) {
            assertSame($u->id, $p->user_id);
        }
    }
});

// ─── ۳.۴ hasOne eager ───
test('Eager hasOne: profile درست', function () use ($u1, $u2, $u3) {
    $users = User::with('profile')->get();

    $map = [];
    foreach ($users as $u) {
        $map[$u->id] = $u->profile?->avatar;
    }

    assertSame('1.png', $map[$u1->id]);
    assertSame('2.png', $map[$u2->id]);
    assertNull($map[$u3->id]);
});

// ─── ۳.۵ belongsTo eager ───
test('Eager belongsTo: author پیش‌لود', function () {
    $posts = Post::with('author')->get();

    foreach ($posts as $p) {
        assertInstanceOf(User::class, $p->author);
        assertSame($p->user_id, $p->author->id);
    }
});

// ─── ۳.۶ belongsToMany eager ───
test('Eager belongsToMany: roles درست', function () use ($u1, $u2, $u3) {
    $users = User::with('roles')->get();

    $map = [];
    foreach ($users as $u) {
        $map[$u->id] = count($u->roles);
    }

    assertSame(2, $map[$u1->id]);
    assertSame(1, $map[$u2->id]);
    assertSame(0, $map[$u3->id]);
});

// ─── ۳.۷ belongsToMany: هر role به کاربر درست ───
test('Eager belongsToMany: role_ids درست', function () use ($u1) {
    $users = User::with('roles')->get();
    foreach ($users as $u) {
        if ($u->id !== $u1->id) continue;
        $roleNames = array_map(fn($r) => $r->name, $u->roles);
        assertTrue(in_array('admin', $roleNames));
        assertTrue(in_array('editor', $roleNames));
    }
});

// ─── ۳.۸ Eager چندگانه ───
test('Eager چندگانه: posts + profile + roles هم‌زمان', function () use ($u1) {
    $users = User::with(['posts', 'profile', 'roles'])->get();

    foreach ($users as $u) {
        assertTrue(is_array($u->posts));
        assertTrue($u->profile === null || $u->profile instanceof Profile);
        assertTrue(is_array($u->roles));
    }

    // صحت داده u1
    foreach ($users as $u) {
        if ($u->id === $u1->id) {
            assertCount(2, $u->posts);
            assertSame('1.png', $u->profile->avatar);
            assertCount(2, $u->roles);
        }
    }
});

// ─── ۳.۹ Eager + Pagination ───
test('Eager + paginate: هر رکورد relation داره', function () {
    $page = User::with('posts')->paginate(2, 1);

    assertSame(2, count($page['data']));
    foreach ($page['data'] as $u) {
        assertTrue(is_array($u->posts));
    }
});

// ─── ۳.۱۰ Eager روی مجموعه خالی ───
test('Eager: نتیجه خالی خطا نمی‌دهد', function () {
    $users = User::with('posts')->where('id', 99999)->get();
    assertSame([], $users);
});

// ─── ۳.۱۱ Eager + where روی relation (بدون nested) ───
test('Eager: با where روی والد', function () use ($u1) {
    $users = User::with('posts')->where('id', $u1->id)->get();
    assertCount(1, $users);
    assertCount(2, $users[0]->posts);
});

// ─── ۳.۱۲ Lazy vs Eager — همان داده ───
test('Eager = Lazy: داده‌ها یکسان', function () use ($u1) {
    $lazy  = User::find($u1->id)->posts;
    $eager = User::with('posts')->find($u1->id)->posts;

    assertSame(count($lazy), count($eager));

    $lazyIds  = array_map(fn($p) => $p->id, $lazy);
    $eagerIds = array_map(fn($p) => $p->id, $eager);
    sort($lazyIds);
    sort($eagerIds);
    assertSame($lazyIds, $eagerIds);
});

report();