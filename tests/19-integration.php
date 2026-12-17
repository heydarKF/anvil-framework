<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/models.php';
require __DIR__ . '/auth-helpers.php';
require __DIR__ . '/http-helpers.php';

use Core\Application;
use Core\Auth\{Auth, Csrf, Rbac};
use Core\Database\Database;
use Core\Request;
use Core\Response;
use Core\Session;

echo "\n📦 فاز ۱۹: یکپارچگی (Integration)\n";

$db = Database::getInstance();

foreach (['permission_role', 'user_roles', 'permissions', 'roles', 'remember_tokens', 'rate_limits'] as $t) {
    $db->statement("DELETE FROM $t");
}
$db->statement("DELETE FROM users");

// ─── Helper محلی ───
$makeUser = function (array $attrs = []) {
    return User::create(array_merge([
        'name'     => 'کاربر تست',
        'email'    => 'test_' . uniqid() . '@int.com',
        'password' => password_hash('x', PASSWORD_BCRYPT, ['cost' => 4]),
    ], $attrs));
};

// ─── ۱۹.۱ ───
test('Integration: Application با کانفیگ تست بالا می‌آید', function () {
    $base = dirname(__DIR__);
    $app = Application::boot($base);
    assertInstanceOf(Application::class, $app);
    assertInstanceOf(\Core\Container::class, $app->container());
    assertInstanceOf(\Core\Config::class,  $app->config());
    assertInstanceOf(\Core\Router::class,  $app->router());
});

// ─── ۱۹.۲ ───
test('Integration: همه سرویس‌ها از Container قابل resolve', function () {
    $app = Application::getInstance();
    assertInstanceOf(Auth::class,     $app->make(Auth::class));
    assertInstanceOf(Csrf::class,     $app->make(Csrf::class));
    assertInstanceOf(Rbac::class,     $app->make(Rbac::class));
    assertInstanceOf(Session::class,  $app->make(Session::class));
    assertInstanceOf(Database::class, $app->make(Database::class));
});

// ─── ۱۹.۳ ───
test('Integration: ثبت‌نام → Login → user()', function () use ($makeUser) {
    $ctx = makeAuthContext();

    $hash = $ctx['auth']->hashPassword('secret123');
    $user = $makeUser(['email' => 'integration@test.com', 'password' => $hash]);

    $ok = $ctx['auth']->attempt('integration@test.com', 'secret123');
    assertTrue($ok);
    assertTrue($ctx['auth']->check());
    assertSame($user->id, $ctx['auth']->id());
});

// ─── ۱۹.۴ ───
test('Integration: Auth + RBAC — role attach', function () use ($makeUser) {
    $ctx = makeAuthContext();
    $user = User::where('email', 'integration@test.com')->first();
    $role = Role::create(['name' => 'editor', 'label' => 'نویسنده']);

    $ctx['rbac']->assignRole($user->id, $role->id);
    assertTrue($ctx['rbac']->hasRole($user->id, 'editor'));
    assertFalse($ctx['rbac']->hasRole($user->id, 'admin'));
});

// ─── ۱۹.۵ ───
test('Integration: AuthMiddleware دسترسی می‌دهد', function () {
    $ctx = makeAuthContext();
    $ctx['auth']->attempt('integration@test.com', 'secret123');

    $container = Application::getInstance()->container();
    $container->instance(Auth::class, $ctx['auth']);

    $router = makeRouter();
    $router->get('/protected', fn($r) => Response::html('دسترسی دادی'), null, [
        'Core\Middleware\AuthMiddleware',
    ]);

    $res = $router->dispatch(makeRequest('GET', '/protected'));
    assertSame(200, $res->getStatusCode());
});

// ─── ۱۹.۶ ───
test('Integration: AuthMiddleware بدون login → 401', function () {
    $ctx = makeAuthContext();
    $container = Application::getInstance()->container();
    $container->instance(Auth::class, $ctx['auth']);

    $router = makeRouter();
    $router->get('/protected', fn($r) => Response::html('دسترسی'), null, [
        'Core\Middleware\AuthMiddleware',
    ]);

    $req = makeRequest('GET', '/protected', [], [], ['X-Requested-With' => 'XMLHttpRequest']);
    $res = $router->dispatch($req);
    assertSame(401, $res->getStatusCode());
});

// ─── ۱۹.۷ ───
test('Integration: Model → View → HTML', function () use ($makeUser) {
    $user = $makeUser(['name' => 'نمایشی', 'email' => 'view@test.com']);

    $tmp = sys_get_temp_dir() . '/omni_int_' . uniqid();
    @mkdir($tmp, 0777, true);
    file_put_contents($tmp . '/show.twig',
        '<h1>{{ user.name }}</h1><p>{{ user.email }}</p>');

    $view = new \Core\View\View(['paths' => [$tmp], 'cache' => false, 'debug' => true]);
    $html = $view->render('show.twig', ['user' => $user->toArray()]);

    assertTrue(strpos($html, '<h1>نمایشی</h1>') !== false);
    assertTrue(strpos($html, 'view@test.com') !== false);

    @unlink($tmp . '/show.twig');
    @rmdir($tmp);
});

// ─── ۱۹.۸ ───
test('Integration: Jalali filter روی دیتای Model', function () use ($makeUser) {
    $user = $makeUser(['name' => 'تاریخ‌دار', 'email' => 'date@test.com']);

    $tmp = sys_get_temp_dir() . '/omni_int_' . uniqid();
    @mkdir($tmp, 0777, true);
    file_put_contents($tmp . '/date.twig', '{{ created|jalali }}');

    $view = new \Core\View\View(['paths' => [$tmp], 'cache' => false, 'debug' => true]);
    $html = $view->render('date.twig', ['created' => $user->created_at]);

    assertTrue(strpos($html, '140') !== false);

    @unlink($tmp . '/date.twig');
    @rmdir($tmp);
});

// ─── ۱۹.۹ ───
test('Integration: Route → Controller → Response', function () use ($makeUser) {
    $makeUser();   // حداقل یه کاربر

    $router = makeRouter();
    $router->get('/users', function (Request $r) {
        $users = User::limit(5)->get();
        return Response::json(['ok' => true, 'count' => count($users)]);
    });

    $res = $router->dispatch(makeRequest('GET', '/users'));
    $data = json_decode($res->getContent(), true);

    assertSame(200, $res->getStatusCode());
    assertTrue($data['ok']);
    assertTrue($data['count'] > 0);
});

// ─── ۱۹.۱۰ ───
test('Integration: دو middleware پشت سر هم', function () {
    $router = makeRouter();
    $router->get('/chain', fn($r) => Response::html('done'), null, [
        'TestFixtures\AddHeaderMiddleware',
        'TestFixtures\AddHeaderMiddleware',
    ]);

    $res = $router->dispatch(makeRequest('GET', '/chain'));
    assertSame('done', $res->getContent());
    assertSame('passed', $res->getHeaders()['X-Middleware'] ?? null);
});

// ─── ۱۹.۱۱ ───
test('Integration: Route param → Model find', function () use ($makeUser) {
    $user = $makeUser(['name' => 'پارامتری', 'email' => 'param@test.com']);

    $router = makeRouter();
    $router->get('/users/{id}', function (Request $r, string $id) {
        $user = User::find((int) $id);
        if (!$user) return Response::json(['ok' => false], 404);
        return Response::json(['ok' => true, 'name' => $user->name]);
    });

    $res = $router->dispatch(makeRequest('GET', '/users/' . $user->id));
    $data = json_decode($res->getContent(), true);

    assertSame(200, $res->getStatusCode());
    assertSame('پارامتری', $data['name']);
});

// ─── ۱۹.۱۲ ───
test('Integration: CSRF Middleware جلوی POST بدون token', function () {
    $router = makeRouter();
    $router->post('/post', fn($r) => Response::json(['ok' => true]), null, [
        'Core\Middleware\CsrfMiddleware',
    ]);

    $res = $router->dispatch(makeRequest('POST', '/post'));
    assertSame(419, $res->getStatusCode());
});

// ─── ۱۹.۱۳ ───
test('Integration: Soft Delete', function () use ($makeUser) {
    $user = $makeUser(['name' => 'حذف‌شونده', 'email' => 'del@test.com']);
    $user->delete();

    assertNull(User::find($user->id));
    assertTrue(User::withTrashed()->find($user->id) !== null);
});

// ─── ۱۹.۱۴ ───
test('Integration: Eager Load + Paginate', function () use ($makeUser) {
    $user = $makeUser(['name' => 'شلوغ', 'email' => 'busy@test.com']);

    for ($i = 0; $i < 3; $i++) {
        Post::create([
            'user_id' => $user->id,
            'title'   => "Post $i",
            'status'  => 'published',
        ]);
    }

    $page = User::with('posts')->where('id', $user->id)->paginate(10, 1);

    assertSame(1, count($page['data']));
    assertCount(3, $page['data'][0]->posts);
});

// ─── ۱۹.۱۵ ───
test('Integration: Controller با تزریق View', function () {
    $app = Application::getInstance();
    $view = $app->view();
    assertInstanceOf(\Core\View\View::class, $view);
});

report();