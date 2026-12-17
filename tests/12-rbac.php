<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/models.php';
require __DIR__ . '/auth-helpers.php';

use Core\Auth\Rbac;
use Core\Database\Database;

echo "\n📦 فاز ۱۲: RBAC\n";

$db = Database::getInstance();

// پاک‌سازی
foreach (['permission_role', 'user_roles', 'permissions', 'roles', 'users'] as $t) {
    $db->statement("DELETE FROM $t");
}

// داده پایه
$rbac = new Rbac($db);

$u1 = User::create(['name' => 'Admin', 'email' => 'admin@rbac.com', 'password' => 'x']);
$u2 = User::create(['name' => 'Editor', 'email' => 'editor@rbac.com', 'password' => 'x']);
$u3 = User::create(['name' => 'Viewer', 'email' => 'viewer@rbac.com', 'password' => 'x']);

$rAdmin  = Role::create(['name' => 'admin', 'label' => 'مدیر']);
$rEditor = Role::create(['name' => 'editor', 'label' => 'نویسنده']);
$rViewer = Role::create(['name' => 'viewer', 'label' => 'بیننده']);

$db->table('permissions')->insertMany([
    ['name' => 'users.create', 'label' => 'ساخت کاربر'],
    ['name' => 'users.delete', 'label' => 'حذف کاربر'],
    ['name' => 'posts.create', 'label' => 'ساخت پست'],
    ['name' => 'posts.edit',   'label' => 'ویرایش پست'],
    ['name' => 'posts.view',   'label' => 'مشاهده پست'],
]);

$pCreateUser = (int) $db->table('permissions')->where('name', 'users.create')->first()['id'];
$pDeleteUser = (int) $db->table('permissions')->where('name', 'users.delete')->first()['id'];
$pCreatePost = (int) $db->table('permissions')->where('name', 'posts.create')->first()['id'];
$pEditPost   = (int) $db->table('permissions')->where('name', 'posts.edit')->first()['id'];
$pViewPost   = (int) $db->table('permissions')->where('name', 'posts.view')->first()['id'];

// ─── ۱۲.۱ assignRole ───
test('RBAC: assignRole کاربر را به نقش وصل می‌کند', function () use ($rbac, $u1, $rAdmin) {
    $rbac->assignRole($u1->id, $rAdmin->id);
    assertTrue($rbac->hasRole($u1->id, 'admin'));
});

// ─── ۱۲.۲ assignRole تکراری ───
test('RBAC: assignRole تکراری خطا نمی‌دهد', function () use ($rbac, $u1, $rAdmin) {
    $rbac->assignRole($u1->id, $rAdmin->id);
    $rbac->assignRole($u1->id, $rAdmin->id);
    assertSame(1, count($rbac->roles($u1->id)));
});

// ─── ۱۲.۳ hasRole منفی ───
test('RBAC: hasRole برای نقش ناموجود → false', function () use ($rbac, $u2) {
    assertFalse($rbac->hasRole($u2->id, 'admin'));
});

// ─── ۱۲.۴ roles ───
test('RBAC: roles لیست نام‌ها را می‌دهد', function () use ($rbac, $u1, $rAdmin, $rEditor) {
    $rbac->assignRole($u1->id, $rEditor->id);
    $roles = $rbac->roles($u1->id);
    assertCount(2, $roles);
    assertTrue(in_array('admin', $roles));
    assertTrue(in_array('editor', $roles));
});

// ─── ۱۲.۵ assignPermissionToRole ───
test('RBAC: assignPermissionToRole', function () use ($rbac, $u1, $rAdmin, $pCreateUser, $pDeleteUser, $pCreatePost, $pEditPost) {
    $rbac->assignPermissionToRole($rAdmin->id, $pCreateUser);
    $rbac->assignPermissionToRole($rAdmin->id, $pDeleteUser);
    $rbac->assignPermissionToRole($rAdmin->id, $pCreatePost);
    $rbac->assignPermissionToRole($rAdmin->id, $pEditPost);

    assertTrue($rbac->hasPermission($u1->id, 'users.create'));
    assertTrue($rbac->hasPermission($u1->id, 'posts.edit'));
});

// ─── ۱۲.۶ permission از طریق نقش ارثی ───
test('RBAC: permission از طریق نقش به کاربر می‌رسد', function () use ($rbac, $u1) {
    $perms = $rbac->permissions($u1->id);
    assertTrue(in_array('users.create', $perms));
    assertTrue(in_array('posts.create', $perms));
});

// ─── ۱۲.۷ hasPermission منفی ───
test('RBAC: hasPermission برای نقش بدون اجازه → false', function () use ($rbac, $u2) {
    assertFalse($rbac->hasPermission($u2->id, 'users.create'));
});

// ─── ۱۲.۸ hasAnyRole ───
test('RBAC: hasAnyRole', function () use ($rbac, $u1, $u3) {
    assertTrue($rbac->hasAnyRole($u1->id, ['admin', 'viewer']));
    assertFalse($rbac->hasAnyRole($u3->id, ['admin', 'editor']));
});

// ─── ۱۲.۹ hasAllRoles ───
test('RBAC: hasAllRoles', function () use ($rbac, $u1) {
    assertTrue($rbac->hasAllRoles($u1->id, ['admin', 'editor']));
    assertFalse($rbac->hasAllRoles($u1->id, ['admin', 'viewer']));
});

// ─── ۱۲.۱۰ hasAnyPermission ───
test('RBAC: hasAnyPermission', function () use ($rbac, $u1) {
    assertTrue($rbac->hasAnyPermission($u1->id, ['users.create', 'unknown']));
    assertFalse($rbac->hasAnyPermission($u1->id, ['unknown1', 'unknown2']));
});

// ─── ۱۲.۱۱ revokeRole ───
test('RBAC: revokeRole نقش را می‌گیرد', function () use ($rbac, $u1, $rEditor) {
    $rbac->revokeRole($u1->id, $rEditor->id);
    assertFalse($rbac->hasRole($u1->id, 'editor'));
    assertTrue($rbac->hasRole($u1->id, 'admin'));   // ← admin باقی
});

// ─── ۱۲.۱۲ revokePermissionFromRole ───
test('RBAC: revokePermissionFromRole', function () use ($rbac, $u1, $rAdmin, $pCreateUser) {
    $rbac->revokePermissionFromRole($rAdmin->id, $pCreateUser);
    assertFalse($rbac->hasPermission($u1->id, 'users.create'));
    // ← بقیه اجازه‌ها باید بمونن
    assertTrue($rbac->hasPermission($u1->id, 'posts.edit'));
});

// ─── ۱۲.۱۳ بازگردانی وضعیت ───
test('RBAC: assign مجدد نقش', function () use ($rbac, $u1, $rEditor) {
    $rbac->assignRole($u1->id, $rEditor->id);
    assertTrue($rbac->hasRole($u1->id, 'editor'));
});

report();