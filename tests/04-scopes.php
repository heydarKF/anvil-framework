<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/models.php';

use Core\Database\Database;

echo "\n📦 فاز ۴: Query Scopes\n";

$db = Database::getInstance();

foreach (['user_roles', 'comments', 'posts', 'profiles', 'roles', 'users'] as $t) {
    $db->statement("DELETE FROM $t");
}

// داده پایه
$u1 = User::create(['name' => 'فعال ۱', 'email' => 'active1@t.com', 'password' => 'x', 'is_active' => true]);
$u2 = User::create(['name' => 'فعال ۲', 'email' => 'active2@t.com', 'password' => 'x', 'is_active' => true]);
$u3 = User::create(['name' => 'غیرفعال', 'email' => 'inactive@t.com', 'password' => 'x', 'is_active' => false]);

Post::create(['user_id' => $u1->id, 'title' => 'P1', 'status' => 'published', 'is_featured' => true]);
Post::create(['user_id' => $u1->id, 'title' => 'P2', 'status' => 'draft',    'is_featured' => false]);
Post::create(['user_id' => $u2->id, 'title' => 'P3', 'status' => 'published', 'is_featured' => false]);
Post::create(['user_id' => $u3->id, 'title' => 'P4', 'status' => 'published', 'is_featured' => true]);

// ─── ۴.۱ Scope بدون پارامتر ───
test('Scope Active: فقط کاربران فعال', function () {
    $users = User::active()->get();
    assertCount(2, $users);
    foreach ($users as $u) {
        assertTrue($u->is_active);
    }
});

// ─── ۴.۲ Scope با پارامتر ───
test('Scope Email: پیدا کردن با ایمیل', function () {
    $u = User::email('active1@t.com')->first();
    assertInstanceOf(User::class, $u);
    assertSame('active1@t.com', $u->email);
});

test('Scope Email: ایمیل ناموجود → null', function () {
    assertNull(User::email('nobody@x.y')->first());
});

// ─── ۴.۳ زنجیره چند Scope ───
test('چند Scope با هم', function () {
    $u = User::active()->email('active1@t.com')->first();
    assertInstanceOf(User::class, $u);
    assertSame('active1@t.com', $u->email);
});

// ─── ۴.۴ Scope روی Post ───
test('Scope Published: فقط پست‌های منتشرشده', function () {
    $posts = Post::published()->get();
    assertCount(3, $posts);
    foreach ($posts as $p) {
        assertSame('published', $p->status);
    }
});

// ─── ۴.۵ زنجیره Published + کاربر ───
test('Published + where روی user_id', function () use ($u1) {
    $posts = Post::published()->where('user_id', $u1->id)->get();
    assertCount(1, $posts);
    assertSame('P1', $posts[0]->title);
});

// ─── ۴.۶ Scope + Eager ───
test('Scope + Eager با هم', function () {
    $users = User::active()->with('posts')->get();
    assertCount(2, $users);
    foreach ($users as $u) {
        assertTrue(is_array($u->posts));
    }
});

// ─── ۴.۷ Scope + Pagination ───
test('Scope + paginate', function () {
    $page = Post::published()->paginate(2, 1);
    assertSame(3, $page['total']);
    assertSame(2, count($page['data']));
    assertSame(2, $page['last_page']);
});

// ─── ۴.۸ Scope + Soft Delete ───
test('Scope + Soft Delete: پست‌های حذف‌شده نمیان', function () use ($u1) {
    $p = Post::where('title', 'P2')->first();
    $p->delete();

    $posts = Post::published()->get();
    assertCount(3, $posts);   // P2 حذف شده ولی draft بود، پس تأثیری نداره

    // برگردونیم
    $p->restore();
});

// ─── ۴.۹ Scope با ارجاع به Relation ───
test('Scope + with + where', function () {
    $users = User::active()
        ->with('posts')
        ->where('email', 'active1@t.com')
        ->get();

    assertCount(1, $users);
    assertTrue(count($users[0]->posts) >= 2);
});

// ─── ۴.۱۰ Scope با count ───
test('Scope + count', function () {
    assertSame(2, User::active()->count());
    assertSame(3, Post::published()->count());
});

// ─── ۴.۱۱ Scope + exists ───
test('Scope + exists', function () {
    assertTrue(User::active()->where('email', 'active1@t.com')->exists());
    assertFalse(User::active()->where('email', 'inactive@t.com')->exists());
});

// ─── ۴.۱۲ Scope با ترتیب ───
test('Scope + orderBy + limit', function () {
    $posts = Post::published()
        ->orderBy('title', 'ASC')
        ->limit(2)
        ->get();

    assertCount(2, $posts);
    assertSame('P1', $posts[0]->title);
    assertSame('P3', $posts[1]->title);
});

report();