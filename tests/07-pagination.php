<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/models.php';

use Core\Database\Database;

echo "\n📦 فاز ۷: Pagination\n";

$db = Database::getInstance();

foreach (['user_roles', 'comments', 'posts', 'profiles', 'roles', 'users'] as $t) {
    $db->statement("DELETE FROM $t");
}

// ۲۵ کاربر بساز
for ($i = 1; $i <= 25; $i++) {
    User::create([
        'name'  => sprintf('User %02d', $i),
        'email' => "u{$i}@t.com",
        'password' => 'x',
        'is_active' => $i % 2 === 0,
    ]);
}

// ─── ۷.۱ ساختار خروجی ───
test('Pagination: ساختار کامل', function () {
    $page = User::paginate(10, 1);
    assertTrue(isset($page['data']));
    assertTrue(isset($page['total']));
    assertTrue(isset($page['per_page']));
    assertTrue(isset($page['current_page']));
    assertTrue(isset($page['last_page']));
    assertSame(25, $page['total']);
    assertSame(10, $page['per_page']);
    assertSame(1, $page['current_page']);
    assertSame(3, $page['last_page']);
});

// ─── ۷.۲ data از نوع Model ───
test('Pagination: items از نوع Model', function () {
    $page = User::paginate(10, 1);
    foreach ($page['data'] as $u) {
        assertInstanceOf(User::class, $u);
    }
});

// ─── ۷.۳ تعداد در صفحه ───
test('Pagination: تعداد هر صفحه درست', function () {
    assertSame(10, count(User::paginate(10, 1)['data']));
    assertSame(10, count(User::paginate(10, 2)['data']));
    assertSame(5,  count(User::paginate(10, 3)['data']));   // ۲۵ - ۲۰ = ۵
});

// ─── ۷.۴ صفحات متفاوت → رکوردهای متفاوت ───
test('Pagination: صفحه‌ها رکوردهای متفاوت دارند', function () {
    $p1 = User::paginate(10, 1)['data'];
    $p2 = User::paginate(10, 2)['data'];

    $ids1 = array_map(fn($u) => $u->id, $p1);
    $ids2 = array_map(fn($u) => $u->id, $p2);

    assertSame(0, count(array_intersect($ids1, $ids2)));
});

// ─── ۷.۵ صفحه آخر ناقص ───
test('Pagination: صفحه آخر ناقص', function () {
    $page = User::paginate(10, 3);
    assertSame(5, count($page['data']));
    assertSame(3, $page['current_page']);
    assertSame(3, $page['last_page']);
});

// ─── ۷.۶ صفحه خالی (بعد از آخر) ───
test('Pagination: صفحه بعد از آخر → آرایه خالی', function () {
    $page = User::paginate(10, 99);
    assertSame([], $page['data']);
    assertSame(25, $page['total']);
});

// ─── ۷.۷ page < 1 به 1 اصلاح می‌شود ───
test('Pagination: page صفر و منفی → 1', function () {
    $page = User::paginate(10, 0);
    assertSame(1, $page['current_page']);

    $page = User::paginate(10, -5);
    assertSame(1, $page['current_page']);
});

// ─── ۷.۸ Pagination با where ───
test('Pagination + where: total فیلترشده', function () {
    $page = User::where('is_active', true)->paginate(5, 1);
    assertSame(12, $page['total']);   // 12 کاربر فعال (زوج‌ها)
    assertSame(3, $page['last_page']);
    foreach ($page['data'] as $u) {
        assertTrue($u->is_active);
    }
});

// ─── ۷.۹ Pagination + orderBy ───
test('Pagination + orderBy: ترتیب رعایت می‌شود', function () {
    $page = User::orderBy('name', 'ASC')->paginate(5, 1);
    $names = array_map(fn($u) => $u->name, $page['data']);
    assertSame(['User 01', 'User 02', 'User 03', 'User 04', 'User 05'], $names);
});

// ─── ۷.۱۰ Pagination + Eager ───
test('Pagination + Eager: هر رکورد relation داره', function () {
    $u = User::where('email', 'u1@t.com')->first();
    Post::create(['user_id' => $u->id, 'title' => 'PP1', 'status' => 'draft']);

    $page = User::with('posts')->paginate(5, 1);
    foreach ($page['data'] as $u) {
        assertTrue(is_array($u->posts));
    }
});

// ─── ۷.۱۱ Pagination + soft delete ───
test('Pagination + soft delete: حذف‌شده‌ها نمیان', function () {
    $u = User::where('email', 'u5@t.com')->first();
    $u->delete();

    $page = User::paginate(10, 1);
    assertSame(24, $page['total']);

    foreach ($page['data'] as $u) {
        assertNull($u->deleted_at);
    }
});

// ─── ۷.۱۲ onlyTrashed + Pagination ───
test('Pagination + onlyTrashed', function () {
    $page = User::onlyTrashed()->paginate(10, 1);
    assertSame(1, $page['total']);
    foreach ($page['data'] as $u) {
        assertTrue($u->deleted_at !== null);
    }
});

// ─── ۷.۱۳ withTrashed + Pagination ───
test('Pagination + withTrashed: همه', function () {
    $page = User::withTrashed()->paginate(10, 1);
    assertSame(25, $page['total']);
});

// ─── ۷.۱۴ perPage بزرگتر از total ───
test('Pagination: perPage > total → یک صفحه', function () {
    $page = User::withTrashed()->paginate(100, 1);
    assertSame(25, count($page['data']));
    assertSame(1, $page['last_page']);
});
// ─── ۷.۱۵ Post paginate ───
test('Pagination: Post هم یکسان', function () {
    $u = User::where('email', 'u1@t.com')->first();
    for ($i = 1; $i <= 7; $i++) {
        Post::create(['user_id' => $u->id, 'title' => "Post $i", 'status' => 'draft']);
    }

    $page = Post::paginate(3, 1);
    assertSame(8, $page['total']);   // 1 قبلی + 7 جدید
    assertSame(3, $page['last_page']);
    assertSame(3, count($page['data']));
});

report();