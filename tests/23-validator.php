<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/models.php';

use Core\Validation\Validator;
use Core\Validation\UploadedFile;
use Core\Database\Database;

echo "\n📦 فاز ۲۳: Validator\n";

// ═══════════════════════════════════════════
// Required
// ═══════════════════════════════════════════

test('Required: فیلد موجود', function () {
    $v = new Validator(['name' => 'Ali'], ['name' => 'required']);
    assertTrue($v->passes());
});

test('Required: فیلد غایب', function () {
    $v = new Validator([], ['name' => 'required']);
    assertTrue($v->fails());
    assertTrue(isset($v->errors()['name']));
});

test('Required: رشته خالی', function () {
    $v = new Validator(['name' => ''], ['name' => 'required']);
    assertTrue($v->fails());
});

test('Required: فقط فاصله', function () {
    $v = new Validator(['name' => '   '], ['name' => 'required']);
    assertTrue($v->fails());
});

test('Required: عدد صفر قبوله', function () {
    $v = new Validator(['age' => 0], ['age' => 'required|integer']);
    assertTrue($v->passes());
});

test('Required: رشته "0" قبوله', function () {
    $v = new Validator(['age' => '0'], ['age' => 'required']);
    assertTrue($v->passes());
});

// ═══════════════════════════════════════════
// Types
// ═══════════════════════════════════════════

test('String: متن معتبر', function () {
    $v = new Validator(['name' => 'Ali'], ['name' => 'string']);
    assertTrue($v->passes());
});

test('String: عدد رد می‌شه', function () {
    $v = new Validator(['name' => 123], ['name' => 'string']);
    assertTrue($v->fails());
});

test('Integer: عدد صحیح', function () {
    $v = new Validator(['age' => 25], ['age' => 'integer']);
    assertTrue($v->passes());
});

test('Integer: رشته عددی', function () {
    $v = new Validator(['age' => '25'], ['age' => 'integer']);
    assertTrue($v->passes());
});

test('Integer: عدد اعشاری رد می‌شه', function () {
    $v = new Validator(['age' => '25.5'], ['age' => 'integer']);
    assertTrue($v->fails());
});

test('Integer: متن رد می‌شه', function () {
    $v = new Validator(['age' => 'abc'], ['age' => 'integer']);
    assertTrue($v->fails());
});

test('Numeric: اعشاری معتبره', function () {
    $v = new Validator(['price' => '12.5'], ['price' => 'numeric']);
    assertTrue($v->passes());
});

test('Email: معتبر', function () {
    $v = new Validator(['email' => 'a@b.com'], ['email' => 'email']);
    assertTrue($v->passes());
});

test('Email: نامعتبر', function () {
    $v = new Validator(['email' => 'not-email'], ['email' => 'email']);
    assertTrue($v->fails());
});

test('Boolean: true قبوله', function () {
    $v = new Validator(['active' => true], ['active' => 'boolean']);
    assertTrue($v->passes());
});

test('Boolean: "on" قبوله', function () {
    $v = new Validator(['active' => 'on'], ['active' => 'boolean']);
    assertTrue($v->passes());
});

test('Array: معتبر', function () {
    $v = new Validator(['tags' => ['a', 'b']], ['tags' => 'array']);
    assertTrue($v->passes());
});

// ═══════════════════════════════════════════
// Min / Max
// ═══════════════════════════════════════════

test('Min: رشته کوتاه', function () {
    $v = new Validator(['name' => 'ab'], ['name' => 'min:3']);
    assertTrue($v->fails());
});

test('Min: رشته بلند', function () {
    $v = new Validator(['name' => 'abcdef'], ['name' => 'min:3']);
    assertTrue($v->passes());
});

test('Min: عدد کم', function () {
    $v = new Validator(['age' => 15], ['age' => 'min:18']);
    assertTrue($v->fails());
});

test('Min: عدد کافی', function () {
    $v = new Validator(['age' => 20], ['age' => 'min:18']);
    assertTrue($v->passes());
});

test('Max: رشته بلند', function () {
    $v = new Validator(['name' => str_repeat('a', 11)], ['name' => 'max:10']);
    assertTrue($v->fails());
});

test('Min: آرایه', function () {
    $v = new Validator(['tags' => ['a']], ['tags' => 'min:2']);
    assertTrue($v->fails());
});

// ═══════════════════════════════════════════
// In / Not In
// ═══════════════════════════════════════════

test('In: مقدار مجاز', function () {
    $v = new Validator(['role' => 'admin'], ['role' => 'in:admin,editor']);
    assertTrue($v->passes());
});

test('In: مقدار غیرمجاز', function () {
    $v = new Validator(['role' => 'hacker'], ['role' => 'in:admin,editor']);
    assertTrue($v->fails());
});

test('NotIn: مقدار غیرمجاز رد می‌شه', function () {
    $v = new Validator(['name' => 'admin'], ['name' => 'not_in:admin,root']);
    assertTrue($v->fails());
});

// ═══════════════════════════════════════════
// Date
// ═══════════════════════════════════════════

test('Date: تاریخ معتبر', function () {
    $v = new Validator(['d' => '2026-09-15'], ['d' => 'date']);
    assertTrue($v->passes());
});

test('Date: نامعتبر', function () {
    $v = new Validator(['d' => 'not-a-date'], ['d' => 'date']);
    assertTrue($v->fails());
});

// ═══════════════════════════════════════════
// Comparison
// ═══════════════════════════════════════════

test('Confirmed: مطابق', function () {
    $v = new Validator([
        'password'              => 'secret123',
        'password_confirmation' => 'secret123',
    ], ['password' => 'confirmed']);
    assertTrue($v->passes());
});

test('Confirmed: غیرمطابق', function () {
    $v = new Validator([
        'password'              => 'secret123',
        'password_confirmation' => 'other',
    ], ['password' => 'confirmed']);
    assertTrue($v->fails());
});

test('Same: مطابق', function () {
    $v = new Validator(['a' => 'x', 'b' => 'x'], ['a' => 'same:b']);
    assertTrue($v->passes());
});

test('Different: متفاوت', function () {
    $v = new Validator(['a' => 'x', 'b' => 'y'], ['a' => 'different:b']);
    assertTrue($v->passes());
});

// ═══════════════════════════════════════════
// Nullable / Sometimes
// ═══════════════════════════════════════════

test('Nullable: null قبوله', function () {
    $v = new Validator(['bio' => null], ['bio' => 'nullable|string']);
    assertTrue($v->passes());
});

test('Nullable: رشته خالی قبوله', function () {
    $v = new Validator(['bio' => ''], ['bio' => 'nullable|min:10']);
    assertTrue($v->passes());
});

test('Nullable: مقدار پر invalid', function () {
    $v = new Validator(['bio' => 'short'], ['bio' => 'nullable|min:10']);
    assertTrue($v->fails());
});

test('Sometimes: فیلد غایب skip می‌شه', function () {
    $v = new Validator([], ['name' => 'sometimes|min:3']);
    assertTrue($v->passes());
});

test('Sometimes: فیلد موجود چک می‌شه', function () {
    $v = new Validator(['name' => 'ab'], ['name' => 'sometimes|min:3']);
    assertTrue($v->fails());
});

// ═══════════════════════════════════════════
// Unique / Exists
// ═══════════════════════════════════════════

$db = Database::getInstance();
$db->statement("DELETE FROM users WHERE email LIKE '%@val.test'");

test('Unique: مقدار یکتا', function () {
    $v = new Validator(
        ['email' => 'unique1@val.test'],
        ['email' => 'unique:users,email']
    );
    assertTrue($v->passes());
});

test('Unique: مقدار تکراری', function () {
    $db = Database::getInstance();
    $db->table('users')->insert([
        'name'       => 'Test',
        'email'      => 'dup@val.test',
        'password'   => 'x',
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s'),
    ]);

    $v = new Validator(['email' => 'dup@val.test'], ['email' => 'unique:users,email']);
    assertTrue($v->fails());
});

test('Unique: با except id', function () {
    $db = Database::getInstance();
    $row = $db->table('users')->where('email', 'dup@val.test')->first();

    // آپدیت خودش رو نباید بلاک کنه
    $v = new Validator(
        ['email' => 'dup@val.test'],
        ['email' => 'unique:users,email,' . $row['id']]
    );
    assertTrue($v->passes());
});

test('Exists: مقدار وجود داره', function () {
    $db = Database::getInstance();
    $row = $db->table('users')->where('email', 'dup@val.test')->first();

    $v = new Validator(['user_id' => $row['id']], ['user_id' => 'exists:users,id']);
    assertTrue($v->passes());
});

test('Exists: مقدار وجود نداره', function () {
    $v = new Validator(['user_id' => 99999999], ['user_id' => 'exists:users,id']);
    assertTrue($v->fails());
});

// ═══════════════════════════════════════════
// Files
// ═══════════════════════════════════════════

test('File: فایل معتبر', function () {
    $file = UploadedFile::fake('doc.pdf', 1024, 'application/pdf');
    $v = new Validator(['doc' => $file], ['doc' => 'file']);
    assertTrue($v->passes());
});

test('Image: فایل عکس', function () {
    $file = UploadedFile::fakeImage('photo.jpg', 2048);
    $v = new Validator(['avatar' => $file], ['avatar' => 'image']);
    assertTrue($v->passes());
});

test('Image: فایل غیرعکس', function () {
    $file = UploadedFile::fake('doc.pdf', 1024, 'application/pdf');
    $v = new Validator(['avatar' => $file], ['avatar' => 'image']);
    assertTrue($v->fails());
});

test('Mimes: پسوند مجاز', function () {
    $file = UploadedFile::fake('doc.pdf', 1024, 'application/pdf');
    $v = new Validator(['doc' => $file], ['doc' => 'mimes:pdf,doc,docx']);
    assertTrue($v->passes());
});

test('Mimes: پسوند غیرمجاز', function () {
    $file = UploadedFile::fake('script.exe', 1024, 'application/exe');
    $v = new Validator(['doc' => $file], ['doc' => 'mimes:pdf,doc']);
    assertTrue($v->fails());
});

test('File max: حجم مجاز', function () {
    $file = UploadedFile::fake('doc.pdf', 1024 * 500, 'application/pdf');   // 500 KB
    $v = new Validator(['doc' => $file], ['doc' => 'max:1000']);
    assertTrue($v->passes());
});

test('File max: حجم زیاد', function () {
    $file = UploadedFile::fake('doc.pdf', 1024 * 3000, 'application/pdf');   // 3000 KB
    $v = new Validator(['doc' => $file], ['doc' => 'max:1000']);
    assertTrue($v->fails());
});

// ═══════════════════════════════════════════
// Custom Rules
// ═══════════════════════════════════════════

test('Custom rule: phone', function () {
    Validator::extend('phone', function ($field, $value, $params) {
        return preg_match('/^09\d{9}$/', (string) $value) === 1;
    });

    $ok = new Validator(['phone' => '09123456789'], ['phone' => 'phone']);
    assertTrue($ok->passes());

    $bad = new Validator(['phone' => '12345'], ['phone' => 'phone']);
    assertTrue($bad->fails());
});

// ═══════════════════════════════════════════
// Error Messages — Persian
// ═══════════════════════════════════════════

test('Message: required فارسی', function () {
    $v = new Validator(
        [],
        ['name' => 'required'],
        [],
        ['name' => 'نام']
    );
    assertSame('نام الزامی است', $v->firstError('name'));
});

test('Message: min با :min جایگزین شده', function () {
    $v = new Validator(
        ['name' => 'ab'],
        ['name' => 'min:5'],
        ['min' => ':attribute باید حداقل :min کاراکتر باشد'],
        ['name' => 'نام']
    );
    assertSame('نام باید حداقل 5 کاراکتر باشد', $v->firstError('name'));
});

test('Message: email فارسی', function () {
    $v = new Validator(
        ['email' => 'bad'],
        ['email' => 'email'],
        [],
        ['email' => 'ایمیل']
    );
    assertTrue(strpos($v->firstError('email'), 'ایمیل') !== false);
});

test('Message: unique فارسی', function () {
    $v = new Validator(
        ['email' => 'dup@val.test'],
        ['email' => 'unique:users,email'],
        [],
        ['email' => 'ایمیل']
    );
    assertTrue(strpos($v->firstError('email'), 'ثبت شده') !== false);
});

// ═══════════════════════════════════════════
// Multiple Errors
// ═══════════════════════════════════════════

test('Multiple: چند فیلد خطا', function () {
    $v = new Validator(
        ['name' => '', 'email' => 'bad', 'age' => 'abc'],
        [
            'name'  => 'required',
            'email' => 'email',
            'age'   => 'integer',
        ]
    );
    assertTrue($v->fails());
    assertSame(3, count($v->errors()));
});

// ═══════════════════════════════════════════
// validated()
// ═══════════════════════════════════════════

test('validated: فقط فیلدهای rule', function () {
    $v = new Validator(
        ['name' => 'Ali', 'age' => 25, 'extra' => 'ignored'],
        ['name' => 'required', 'age' => 'integer']
    );

    $data = $v->validated();

    assertTrue(isset($data['name']));
    assertTrue(isset($data['age']));
    assertFalse(isset($data['extra']));
});

// ═══════════════════════════════════════════
// Optional with other rules
// ═══════════════════════════════════════════

test('Optional + rules: خالی skip می‌شه', function () {
    $v = new Validator([], ['email' => 'email']);
    assertTrue($v->passes());
});

test('Required + other: اول required چک می‌شه', function () {
    $v = new Validator([], ['email' => 'required|email']);
    assertTrue($v->fails());
    // فقط یه error
    assertSame(1, count($v->errors()['email']));
});

report();