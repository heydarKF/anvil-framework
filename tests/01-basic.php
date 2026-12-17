<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/models.php';

use Core\Database\Database;
$db = Database::getInstance();

echo "\n📦 فاز ۱: تست‌های پایه\n";

// ─── ۱.۱ Create ───
test('Create: مدل جدید با id برمی‌گردد', function () {
    $u = User::create(['name' => 'علی', 'email' => 'ali@test.com', 'password' => 'x']);
    assertTrue($u->id > 0);
    assertSame('علی', $u->name);
    assertTrue($u->exists());
});

// ─── ۱.۲ Find ───
test('Find: رکورد با id پیدا می‌شود', function () {
    $u = User::where('email', 'ali@test.com')->first();
    $found = User::find($u->id);
    assertInstanceOf(User::class, $found);
    assertSame('ali@test.com', $found->email);
});

test('Find: id ناموجود → null', function () {
    assertNull(User::find(99999));
});

// ─── ۱.۳ Casts ───
test('Casts: bool از 1 به true تبدیل می‌شود', function () {
    $u = User::where('email', 'ali@test.com')->first();
    assertTrue($u->is_active);
});

test('Casts: json از رشته به آرایه تبدیل می‌شود', function () {
    $u = User::create([
        'name' => 'مهدی', 'email' => 'm@t.com', 'password' => 'x',
        'meta' => ['age' => 30, 'city' => 'قم'],
    ]);
    $fresh = User::find($u->id);
    assertTrue(is_array($fresh->meta));
    assertSame(30, $fresh->meta['age']);
});

// ─── ۱.۴ Mass Assignment ───
test('Mass Assignment: fillable اعمال می‌شود', function () {
    $u = User::create([
        'name' => 'حسن', 'email' => 'h@t.com', 'password' => 'x',
        'created_at' => '1999-01-01 00:00:00',  // ← در fillable نیست
    ]);
    assertFalse($u->created_at === '1999-01-01 00:00:00');
});

// ─── ۱.۵ Update ───
test('Update: تغییر attribute و save', function () {
    $u = User::where('email', 'ali@test.com')->first();
    $u->name = 'علی جدید';
    $u->save();
    $fresh = User::find($u->id);
    assertSame('علی جدید', $fresh->name);
});

test('Update: متد update آرایه', function () {
    $u = User::where('email', 'ali@test.com')->first();
    $u->update(['name' => 'نام سوم']);
    assertSame('نام سوم', User::find($u->id)->name);
});

// ─── ۱.۶ Delete (Soft) ───
test('Delete: soft delete ستون deleted_at را پر می‌کند', function () {
    $u = User::where('email', 'm@t.com')->first();
    $u->delete();
    assertNull(User::find($u->id));   // ← با soft delete فیلتر می‌شود
    assertTrue(User::withTrashed()->find($u->id) !== null);
});

test('Delete: onlyTrashed فقط حذف‌شده‌ها', function () {
    $deleted = User::onlyTrashed()->get();
    assertTrue(count($deleted) >= 1);
});

// ─── ۱.۷ Restore ───
test('Restore: بازگردانی از soft delete', function () {
    $u = User::onlyTrashed()->first();
    $id = $u->id;
    $u->restore();
    assertTrue(User::find($id) !== null);
    assertNull(User::withTrashed()->find($id)->deleted_at);
});

// ─── ۱.۸ Refresh ───
test('Refresh: همگام‌سازی با دیتابیس', function () {
    $u = User::where('email', 'ali@test.com')->first();
    $originalName = $u->name;

    // تغییر بیرونی
    Database::getInstance()->table('users')->where('id', $u->id)->update(['name' => 'X']);
    $u->refresh();
    assertSame('X', $u->name);
});

// ─── ۱.۹ Count / Exists ───
test('Count: تعداد درست', function () {
    $c = User::count();
    assertTrue($c >= 2);
});

test('Exists: رکورد هست/نیست', function () {
    assertTrue(User::where('email', 'ali@test.com')->exists());
    assertFalse(User::where('email', 'nobody@x.y')->exists());
});

// ─── ۱.۱۰ Pluck ───
test('Pluck: آرایه از یک ستون', function () {
    $emails = User::pluck('email');
    assertTrue(in_array('ali@test.com', $emails));
});

// ─── ۱.۱۱ toArray + Hidden ───
test('toArray: password در خروجی نیست', function () {
    $u = User::where('email', 'ali@test.com')->first();
    $arr = $u->toArray();
    assertFalse(array_key_exists('password', $arr));
    assertTrue(array_key_exists('name', $arr));
});

// ─── ۱.۱۲ Bulk Update / Delete ───
test('Bulk Update: بدون events اعمال می‌شود', function () {
    User::where('email', 'ali@test.com')->update(['is_active' => false]);
    assertFalse((bool)User::where('email', 'ali@test.com')->first()->is_active);
});

report();