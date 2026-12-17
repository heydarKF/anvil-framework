<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/models.php';
require __DIR__ . '/auth-helpers.php';
require __DIR__ . '/http-helpers.php';

use Core\Support\Jalali;
use Core\Database\Database;
use Core\Cache\CacheManager;
use Core\Queue\{Job, QueueManager};
use Core\Logging\LogManager;
use Core\Validation\{Validator, UploadedFile};
use Core\Storage\StorageManager;
use Core\Storage\Image;
use Core\Exceptions\StorageException;
use Core\Request;
use Core\Response;
use Core\Session;

// ═══════════════════════════════════════════════════════════════
// کلاس‌های کمکی (قبل از تست‌ها)
// ═══════════════════════════════════════════════════════════════

class SimpleJob extends Job
{
    public static array $log = [];
    public int $tries = 3;
    public int $backoff = 1;

    public function __construct(public readonly string $tag) {}

    public function handle(): void
    {
        self::$log[] = $this->tag;
    }
}

class AlwaysFailingJob extends Job
{
    public int $tries = 2;
    public int $backoff = 1;

    public function handle(): void
    {
        throw new \RuntimeException('Always fails');
    }

    public function failed(\Throwable $e): void
    {
        SimpleJob::$log[] = 'AlwaysFailingJob-failed';
    }
}

class CustomDelayJob extends Job
{
    public static array $log = [];
    public int $tries = 3;
    public int $backoff = 100;

    public function handle(): void
    {
        self::$log[] = 'attempt';
        if (count(self::$log) < 2) {
            throw new \RuntimeException('fail first time');
        }
    }

    public function retryDelay(int $attempt): int
    {
        return 1;
    }
}

interface EdgeSomeInterface {}
class EdgeSomeImplementation implements EdgeSomeInterface {}

echo "\n📦 فاز ۲۵: Edge Cases فاز ۱\n";

// ═══════════════════════════════════════════════════════════════
// ۱. JALALI
// ═══════════════════════════════════════════════════════════════

test('Jalali: سال کبیسه 1403', function () {
    [$gy, $gm, $gd] = Jalali::toGregorian(1403, 12, 30);
    assertTrue($gy > 0);
});

test('Jalali: مرز سال — day diff = 1', function () {
    [$y1, $m1, $d1] = Jalali::toGregorian(1403, 12, 30);
    [$y2, $m2, $d2] = Jalali::toGregorian(1404, 1, 1);

    $date1 = new \DateTime("$y1-$m1-$d1");
    $date2 = new \DateTime("$y2-$m2-$d2");
    assertSame(1, (int) $date1->diff($date2)->days);
});

test('Jalali: تاریخ خیلی قدیم 1300', function () {
    [$gy, $gm, $gd] = Jalali::toGregorian(1300, 1, 1);
    assertSame(1921, $gy);
});

test('Jalali: تاریخ آینده 1420', function () {
    [$gy, $gm, $gd] = Jalali::toGregorian(1420, 1, 1);
    assertTrue($gy > 2040);
});

test('Jalali: round-trip 100 سال', function () {
    for ($year = 1350; $year <= 1450; $year += 10) {
        [$gy, $gm, $gd] = Jalali::toGregorian($year, 6, 15);
        [$jy, $jm, $jd] = Jalali::toJalali($gy, $gm, $gd);

        assertSame($year, $jy);
        assertSame(6, $jm);
        assertSame(15, $jd);
    }
});

test('Jalali: format با فرمت پیچیده', function () {
    $ts = strtotime('2024-03-20 14:30:45');
    $result = Jalali::format('l، j F Y — H:i', $ts);
    assertTrue(str_contains($result, '1403'));
    assertTrue(str_contains($result, 'فروردین'));
    assertTrue(str_contains($result, '14:30'));
});

// ═══════════════════════════════════════════════════════════════
// ۲. DATABASE
// ═══════════════════════════════════════════════════════════════

$db = Database::getInstance();

test('Database: transaction rollback در خطا', function () use ($db) {
    $before = $db->table('users')->count();

    try {
        $db->transaction(function (Database $d) {
            $d->table('users')->insert([
                'name' => 'Rollback Test', 'email' => 'rollback@edge.test', 'password' => 'x',
            ]);
            throw new \RuntimeException('Deliberate rollback');
        });
    } catch (\RuntimeException) {}

    assertSame($before, $db->table('users')->count());
    assertFalse($db->table('users')->where('email', 'rollback@edge.test')->exists());
});

test('Database: transaction commit موفق', function () use ($db) {
    $id = $db->transaction(function (Database $d) {
        return $d->table('users')->insert([
            'name' => 'Commit Test', 'email' => 'commit@edge.test', 'password' => 'x',
        ]);
    });

    assertTrue($id > 0);
    assertTrue($db->table('users')->where('email', 'commit@edge.test')->exists());
    $db->table('users')->where('email', 'commit@edge.test')->delete();
});

test('Database: raw() برای SELECT', function () use ($db) {
    $rows = $db->raw('SELECT 1 as one, 2 as two');
    assertSame(1, count($rows));
    assertSame(1, (int) $rows[0]['one']);
    assertSame(2, (int) $rows[0]['two']);
});

test('Database: raw() با bindings', function () use ($db) {
    $rows = $db->raw('SELECT ? as a, ? as b', ['x', 'y']);
    assertSame('x', $rows[0]['a']);
    assertSame('y', $rows[0]['b']);
});

test('Database: statement() برای INSERT', function () use ($db) {
    $db->statement(
        "INSERT INTO users (name, email, password, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())",
        ['Statement Test', 'stmt@edge.test', 'x']
    );

    assertTrue($db->table('users')->where('email', 'stmt@edge.test')->exists());
    $db->table('users')->where('email', 'stmt@edge.test')->delete();
});

test('Database: insertMany با آرایه خالی', function () use ($db) {
    $result = $db->table('users')->insertMany([]);
    assertSame(0, $result);
});

test('Database: update با آرایه خالی', function () use ($db) {
    $id = $db->table('users')->insert([
        'name' => 'Empty Update', 'email' => 'emptyupd@edge.test', 'password' => 'x',
    ]);

    $affected = $db->table('users')->where('id', $id)->update([]);
    assertSame(0, $affected);

    $db->table('users')->where('id', $id)->delete();
});

test('Database: whereBetween', function () use ($db) {
    $id1 = $db->table('users')->insert(['name' => 'B1', 'email' => 'b1@edge.test', 'password' => 'x']);
    $id2 = $db->table('users')->insert(['name' => 'B2', 'email' => 'b2@edge.test', 'password' => 'x']);
    $id3 = $db->table('users')->insert(['name' => 'B3', 'email' => 'b3@edge.test', 'password' => 'x']);

    $rows = $db->table('users')
        ->whereBetween('id', $id1, $id2)
        ->whereIn('email', ['b1@edge.test', 'b2@edge.test', 'b3@edge.test'])
        ->get();

    assertSame(2, count($rows));

    $db->table('users')->whereIn('email', ['b1@edge.test', 'b2@edge.test', 'b3@edge.test'])->delete();
});

test('Database: increment و decrement', function () use ($db) {
    $id = $db->table('users')->insert([
        'name' => 'Counter', 'email' => 'cnt@edge.test', 'password' => 'x', 'is_active' => 0,
    ]);

    $db->table('users')->where('id', $id)->update(['is_active' => 5]);
    $db->table('users')->where('id', $id)->increment('is_active', 3);

    $row = $db->table('users')->where('id', $id)->first();
    assertSame(8, (int) $row['is_active']);

    $db->table('users')->where('id', $id)->decrement('is_active', 2);
    $row = $db->table('users')->where('id', $id)->first();
    assertSame(6, (int) $row['is_active']);

    $db->table('users')->where('id', $id)->delete();
});

test('Database: toSql و getBindings', function () use ($db) {
    $q = $db->table('users')->where('id', 5)->where('is_active', 1);

    $sql = $q->toSql();
    assertTrue(str_contains($sql, 'SELECT'));
    assertTrue(str_contains($sql, 'WHERE'));

    $bindings = $q->getBindings();
    assertSame(2, count($bindings));
    assertSame(5, $bindings[0]);
});

// ═══════════════════════════════════════════════════════════════
// ۳. MODEL
// ═══════════════════════════════════════════════════════════════

test('Model: forceFill روی فیلد محافظت‌شده', function () {
    $user = new User();
    $user->forceFill(['id' => 999, 'name' => 'Forced']);

    assertSame(999, $user->id);
    assertSame('Forced', $user->name);
});

test('Model: isDirty بعد از تغییر', function () {
    $user = User::create([
        'name' => 'Dirty', 'email' => 'dirty@edge.test', 'password' => 'x',
    ]);

    $fresh = User::find($user->id);
    assertFalse($fresh->isDirty());

    $fresh->name = 'Changed';
    assertTrue($fresh->isDirty());

    $fresh->save();
    assertFalse($fresh->isDirty());

    $user->forceDelete();
});

test('Model: refresh روی مدل غیرموجود', function () {
    $user = new User();
    $user->forceFill(['id' => 999999]);

    $result = $user->refresh();
    assertTrue($result instanceof User);
});

test('Model: delete روی مدل غیرموجود', function () {
    $user = new User();
    $user->forceFill(['id' => 999999]);

    $result = $user->delete();
    assertFalse($result);
});

test('Model: save بار دوم (update)', function () {
    $user = User::create([
        'name' => 'First', 'email' => 'twice@edge.test', 'password' => 'x',
    ]);

    $user->name = 'Second';
    $user->save();

    $fresh = User::find($user->id);
    assertSame('Second', $fresh->name);

    $user->forceDelete();
});

// ═══════════════════════════════════════════════════════════════
// ۴. AUTH
// ═══════════════════════════════════════════════════════════════

test('Auth: needsRehash وقتی cost بالاتر', function () {
    $ctx = makeAuthContext(['bcrypt_cost' => 12]);

    $lowCost = password_hash('x', PASSWORD_BCRYPT, ['cost' => 4]);
    assertTrue($ctx['auth']->needsRehash($lowCost));

    $sameCost = password_hash('x', PASSWORD_BCRYPT, ['cost' => 12]);
    assertFalse($ctx['auth']->needsRehash($sameCost));
});

test('Auth: user() بعد از حذف کاربر از DB', function () {
    $ctx = makeAuthContext();
    $user = User::create([
        'name' => 'Deleted', 'email' => 'del@edge.test', 'password' => 'x',
    ]);

    $ctx['auth']->login($user);
    assertSame($user->id, $ctx['auth']->id());

    $user->forceDelete();

    assertNull($ctx['auth']->user());
    assertTrue($ctx['auth']->guest());
});

test('Auth: چند listener برای یک event', function () {
    $order = [];

    User::on('created', function (User $u) use (&$order) {
        if ($u->email === 'multi-listener@edge.test') $order[] = 'first';
    });
    User::on('created', function (User $u) use (&$order) {
        if ($u->email === 'multi-listener@edge.test') $order[] = 'second';
    });
    User::on('created', function (User $u) use (&$order) {
        if ($u->email === 'multi-listener@edge.test') $order[] = 'third';
    });

    $user = User::create([
        'name' => 'ML', 'email' => 'multi-listener@edge.test', 'password' => 'x',
    ]);

    assertSame(['first', 'second', 'third'], $order);
    $user->forceDelete();
});

test('Auth: logout حذف remember tokens', function () {
    $ctx = makeAuthContext();
    $db  = $ctx['db'];

    $user = User::create([
        'name' => 'Logout', 'email' => 'logout@edge.test', 'password' => 'x',
    ]);

    $ctx['auth']->login($user, remember: true);

    assertSame(1, $db->table('remember_tokens')->where('user_id', $user->id)->count());

    $ctx['auth']->logout();

    assertSame(0, $db->table('remember_tokens')->where('user_id', $user->id)->count());
    $user->forceDelete();
});

// ═══════════════════════════════════════════════════════════════
// ۵. HTTP
// ═══════════════════════════════════════════════════════════════

test('Request: Method Spoofing POST → DELETE', function () {
    $req = makeRequest('POST', '/', [], ['_method' => 'DELETE']);
    assertSame('DELETE', $req->getMethod());
    assertTrue($req->isDelete());
});

test('Request: Method Spoofing POST → PUT', function () {
    $req = makeRequest('POST', '/', [], ['_method' => 'PUT']);
    assertSame('PUT', $req->getMethod());
});

test('Request: isJson تشخیص Content-Type', function () {
    $req = makeRequest('POST', '/', [], [], ['Content-Type' => 'application/json']);
    assertTrue($req->isJson());

    $req2 = makeRequest('POST', '/', [], [], ['Content-Type' => 'text/html']);
    assertFalse($req2->isJson());
});

test('Request: fullUrl با HTTPS', function () {
    $req = new Request(
        server: [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI'    => '/test',
            'HTTPS'          => 'on',
            'HTTP_HOST'      => 'example.com',
        ]
    );

    $url = $req->fullUrl();
    assertTrue(str_starts_with($url, 'https://'));
});

test('Response: noContent', function () {
    $res = Response::noContent();
    assertSame(204, $res->getStatusCode());
    assertSame('', $res->getContent());
});

test('Response: download', function () {
    $tmp = tempnam(sys_get_temp_dir(), 'omni_dl_');
    file_put_contents($tmp, 'file contents here');

    $res = Response::download($tmp, 'custom-name.txt');

    assertSame(200, $res->getStatusCode());
    assertSame('file contents here', $res->getContent());

    @unlink($tmp);
});

test('Response: download فایل ناموجود', function () {
    $res = Response::download('/nonexistent/path/file.txt');
    assertSame(404, $res->getStatusCode());
});

test('Router: match() ناموفق false برمی‌گردونه', function () {
    $router = makeRouter();
    $router->get('/exists', fn($r) => Response::html('ok'));

    $result = $router->match(makeRequest('GET', '/missing'));
    assertFalse($result);
});

// ═══════════════════════════════════════════════════════════════
// ۶. CACHE
// ═══════════════════════════════════════════════════════════════

function makeArrayCache(): CacheManager
{
    return new CacheManager([
        'default' => 'array',
        'stores'  => ['array' => ['driver' => 'array']],
    ]);
}

test('Cache: increment روی کلید ناموجود', function () {
    $c = makeArrayCache();
    assertSame(1, $c->store()->increment('new-counter'));
    assertSame(2, $c->store()->increment('new-counter'));
});

test('Cache: decrement زیر صفر', function () {
    $c = makeArrayCache();
    $c->set('c', 5);

    assertSame(3, $c->store()->decrement('c', 2));
    $result = $c->store()->decrement('c', 10);
    assertTrue($result <= 0);
});

test('Cache: pull روی کلید ناموجود', function () {
    $c = makeArrayCache();
    assertNull($c->store()->pull('missing'));
    assertSame('default', $c->store()->pull('missing', 'default'));
});

test('Cache: tags با آرایه', function () {
    $c = makeArrayCache();

    $c->tags(['users', 'active'])->set('u1', 'ali');

    $c->store()->flushTag('users');
    assertFalse($c->has('u1'));

    $c->tags(['users', 'active'])->set('u2', 'reza');
    $c->store()->flushTag('active');
    assertFalse($c->has('u2'));
});

// ═══════════════════════════════════════════════════════════════
// ۷. QUEUE
// ═══════════════════════════════════════════════════════════════

function makeArrayQueue(): QueueManager
{
    return new QueueManager(
        [
            'default'      => 'array',
            'failed_table' => 'failed_jobs',
            'stores'       => ['array' => ['driver' => 'array']],
        ],
        Database::getInstance()
    );
}

test('Queue: custom retryDelay', function () {
    CustomDelayJob::$log = [];
    $q = makeArrayQueue();
    $q->push(new CustomDelayJob());

    $q->worker()->work(maxJobs: 1);
    assertSame(1, $q->size('default'));
});

test('Queue: worker priority fallback', function () {
    SimpleJob::$log = [];
    $q = makeArrayQueue();

    $q->push(new SimpleJob('only-default'));

    $q->worker(queues: ['high', 'default', 'low'])->work(maxJobs: 1);
    assertSame(['only-default'], SimpleJob::$log);
});

test('Queue: delayed job دقیقاً در زمان', function () {
    SimpleJob::$log = [];
    $q = makeArrayQueue();
    $q->push(new SimpleJob('timed'), 'default', 1);

    assertNull($q->driver()->pop('default'));

    sleep(2);
    $payload = $q->driver()->pop('default');
    assertTrue($payload !== null);
});

test('Queue: failed() callback فراخوانی می‌شه', function () {
    SimpleJob::$log = [];

    $q = makeArrayQueue();
    $q->push(new AlwaysFailingJob());

    sleep(2);
    $q->worker()->work(maxJobs: 1);
    sleep(3);
    $q->worker()->work(maxJobs: 1);

    assertTrue(in_array('AlwaysFailingJob-failed', SimpleJob::$log));
});

// ═══════════════════════════════════════════════════════════════
// ۸. LOGGER
// ═══════════════════════════════════════════════════════════════

test('LogManager: stack ترکیب چند کانال', function () {
    $dir = sys_get_temp_dir() . '/omni_stack_' . uniqid();
    @mkdir($dir, 0777, true);

    $m = new LogManager([
        'default' => 'a',
        'channels' => [
            'a' => ['driver' => 'single', 'path' => $dir . '/a.log'],
            'b' => ['driver' => 'single', 'path' => $dir . '/b.log'],
        ],
    ]);

    $stack = $m->stack(['a', 'b']);
    $stack->info('stacked message');

    assertTrue(is_file($dir . '/a.log'));
    assertTrue(is_file($dir . '/b.log'));

    @unlink($dir . '/a.log');
    @unlink($dir . '/b.log');
    @rmdir($dir);
});

test('Logger: {key} ناموجود دست‌نخورده می‌مونه', function () {
    $dir = sys_get_temp_dir() . '/omni_log_' . uniqid();
    @mkdir($dir, 0777, true);

    $logger = new \Core\Logging\Logger('test', [
        new \Core\Logging\Handlers\SingleFileHandler($dir . '/test.log'),
    ]);

    $logger->info('Hello {name}, {missing} key');
    $content = file_get_contents($dir . '/test.log');

    assertTrue(str_contains($content, 'Hello {name}'));

    @unlink($dir . '/test.log');
    @rmdir($dir);
});

test('JSON Formatter: خروجی قابل parse', function () {
    $f = new \Core\Logging\Formatters\JsonFormatter();
    $line = $f->format('info', 'test', ['user_id' => 5], 'app');

    $decoded = json_decode($line, true);
    assertTrue($decoded !== null);
    assertSame('app', $decoded['channel']);
    assertSame(5, $decoded['context']['user_id']);
});

// ═══════════════════════════════════════════════════════════════
// ۹. VALIDATOR
// ═══════════════════════════════════════════════════════════════

test('Validator: required_if با شرط برقرار', function () {
    $v = new Validator(
        ['method' => 'card'],
        ['card_number' => 'required_if:method,card']
    );
    assertTrue($v->fails());
});

test('Validator: required_if با شرط برقرار نشده', function () {
    $v = new Validator(
        ['method' => 'cod'],
        ['card_number' => 'required_if:method,card']
    );
    assertTrue($v->passes());
});

test('Validator: required_unless', function () {
    $v = new Validator(
        ['type' => 'company'],
        ['company_name' => 'required_unless:type,individual']
    );
    assertTrue($v->fails());

    $v2 = new Validator(
        ['type' => 'individual'],
        ['company_name' => 'required_unless:type,individual']
    );
    assertTrue($v2->passes());
});

test('Validator: rules به صورت آرایه', function () {
    $v = new Validator(
        ['name' => 'Ali', 'age' => 25],
        [
            'name' => ['required', 'string', 'min:2'],
            'age'  => ['required', 'integer', 'min:18'],
        ]
    );
    assertTrue($v->passes());
});

test('Validator: reset custom rules', function () {
    Validator::extend('test_rule_xyz', fn() => true);
    Validator::resetCustomRules();

    $threw = false;
    try {
        new Validator(['x' => 1], ['x' => 'test_rule_xyz']);
    } catch (\RuntimeException) {
        $threw = true;
    }
    assertTrue($threw);
});

test('Validator: min روی رشته یونیکد', function () {
    $v = new Validator(
        ['name' => 'علی'],
        ['name' => 'min:3']
    );
    assertTrue($v->passes());
});

// ═══════════════════════════════════════════════════════════════
// ۱۰. STORAGE
// ═══════════════════════════════════════════════════════════════

function makeEdgeStorage(): array
{
    $base = sys_get_temp_dir() . '/omni_edge_storage_' . uniqid();
    @mkdir($base . '/public', 0777, true);
    @mkdir($base . '/private', 0777, true);

    $manager = new StorageManager([
        'default' => 'public',
        'disks' => [
            'public' => [
                'driver' => 'local', 'root' => $base . '/public',
                'url' => '/uploads', 'public' => true, 'sharding' => 0,
            ],
            'private' => [
                'driver' => 'local', 'root' => $base . '/private',
                'public' => false, 'sharding' => 0,
            ],
            'shard1' => [
                'driver' => 'local', 'root' => $base . '/public',
                'url' => '/uploads', 'public' => true, 'sharding' => 1,
            ],
            'shard3' => [
                'driver' => 'local', 'root' => $base . '/public',
                'url' => '/uploads', 'public' => true, 'sharding' => 3,
            ],
        ],
    ]);

    return [$manager, $base];
}

test('Storage: sharding سطح 1', function () {
    [$s, $dir] = makeEdgeStorage();

    $file = UploadedFile::fake('a.txt', 100, 'text/plain');
    $result = $s->disk('shard1')->store($file);

    $parts = explode('/', $result->path);
    assertSame(2, count($parts));
    assertSame(2, strlen($parts[0]));
});

test('Storage: sharding سطح 3', function () {
    [$s, $dir] = makeEdgeStorage();

    $file = UploadedFile::fake('a.txt', 100, 'text/plain');
    $result = $s->disk('shard3')->store($file);

    $parts = explode('/', $result->path);
    assertSame(4, count($parts));
});

test('Storage: url برای private null', function () {
    [$s, $dir] = makeEdgeStorage();

    $file = UploadedFile::fake('a.txt', 100, 'text/plain');
    $result = $s->disk('private')->store($file);

    assertNull($result->url);
});

test('Storage: extension از MIME', function () {
    [$s, $dir] = makeEdgeStorage();

    $file = UploadedFile::fake('weird.txt', 100, 'text/plain');
    $result = $s->disk('public')->store($file);

    assertTrue(str_ends_with($result->path, '.txt'));
});

test('Storage: copy content را کپی می‌کنه', function () {
    [$s, $dir] = makeEdgeStorage();

    $s->put('a.txt', 'original content');
    $s->disk()->copy('a.txt', 'b.txt');

    assertSame('original content', $s->get('b.txt'));
    assertSame('original content', $s->get('a.txt'));
});

test('Storage: htaccess overwrite نمی‌شه', function () {
    [$s, $dir] = makeEdgeStorage();

    $s->disk('public');
    $custom = '# custom htaccess';
    file_put_contents($dir . '/public/.htaccess', $custom);

    $s->disk('public')->makeDirectory('x');

    assertSame($custom, file_get_contents($dir . '/public/.htaccess'));
});

// ═══════════════════════════════════════════════════════════════
// ۱۱. SESSION
// ═══════════════════════════════════════════════════════════════

test('Session: hasFlash بعد از خواندن false', function () {
    $s = makeSession();
    $s->flash('test', 'value');

    assertTrue($s->hasFlash('test'));
    $s->getFlash('test');
    assertFalse($s->hasFlash('test'));
});

test('Session: چند flash هم‌زمان', function () {
    $s = makeSession();
    $s->flash('a', 'A');
    $s->flash('b', 'B');
    $s->flash('c', 'C');

    assertSame('A', $s->getFlash('a'));
    assertSame('B', $s->getFlash('b'));
    assertSame('C', $s->getFlash('c'));
});

test('Session: regenerate حفظ داده', function () {
    $s = makeSession();
    $s->set('key1', 'value1');
    $s->set('key2', 'value2');

    $s->regenerate();

    assertSame('value1', $s->get('key1'));
    assertSame('value2', $s->get('key2'));
});

// ═══════════════════════════════════════════════════════════════
// ۱۲. CONTAINER
// ═══════════════════════════════════════════════════════════════

test('Container: alias کار می‌کنه', function () {
    $c = new \Core\Container();
    $obj = new \stdClass();
    $c->instance('original', $obj);
    $c->alias('alias', 'original');

    assertTrue($c->has('alias'));
    assertTrue($c->make('alias') === $obj);
});

test('Container: binding interface بدون concrete', function () {
    $c = new \Core\Container();
    $c->bind(EdgeSomeInterface::class, EdgeSomeImplementation::class);

    $instance = $c->make(EdgeSomeInterface::class);
    assertInstanceOf(EdgeSomeImplementation::class, $instance);
});

test('Config: set عمیق', function () {
    $base = sys_get_temp_dir() . '/omni_cfg_' . uniqid();
    @mkdir($base, 0777, true);
    file_put_contents($base . '/test.php', '<?php return ["a" => 1];');

    $cfg = new \Core\Config($base);
    $cfg->set('deep.nested.key', 'value');

    assertSame('value', $cfg->get('deep.nested.key'));

    @unlink($base . '/test.php');
    @rmdir($base);
});

report();