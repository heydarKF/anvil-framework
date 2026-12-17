<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';

use Core\Queue\Job;
use Core\Queue\QueueManager;
use Core\Queue\FailedJobRepository;
use Core\Database\Database;

echo "\n📦 فاز ۲۱: Queue\n";

// ═══════════════════════════════════════════
// Jobهای تست (named classes)
// ═══════════════════════════════════════════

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

class HighPriorityJob extends SimpleJob
{
    public ?string $queue = 'high';
}

class LowPriorityJob extends SimpleJob
{
    public ?string $queue = 'low';
}

class FailingJob extends Job
{
    public static int $count = 0;
    public static int $maxAttempts = 3;
    public int $tries = 3;
    public int $backoff = 1;

    public function handle(): void
    {
        self::$count++;
        if (self::$count < self::$maxAttempts) {
            throw new \RuntimeException("Deliberate fail #" . self::$count);
        }
        SimpleJob::$log[] = "FailingJob-success";
    }

    public function failed(\Throwable $e): void
    {
        SimpleJob::$log[] = "FailingJob-failed";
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
        SimpleJob::$log[] = "AlwaysFailingJob-failed";
    }
}

class SlowJob extends Job
{
    public function handle(): void
    {
        usleep(10000);   // ۱۰ms
        SimpleJob::$log[] = 'slow';
    }
}

// ═══════════════════════════════════════════
// Helpers
// ═══════════════════════════════════════════

function makeQueue(): QueueManager
{
    return new QueueManager(
        [
            'default'      => 'array',
            'failed_table' => 'failed_jobs',
            'stores'       => [
                'array' => ['driver' => 'array'],
            ],
        ],
        Database::getInstance()
    );
}

function resetJobs(): void
{
    SimpleJob::$log = [];
    FailingJob::$count = 0;
    FailingJob::$maxAttempts = 3;
}

function cleanFailed(): void
{
    Database::getInstance()->statement("DELETE FROM failed_jobs");
}

// ═══════════════════════════════════════════
// ۲۱.۱ — Push و Pop
// ═══════════════════════════════════════════

test('Queue: push یک job و get id', function () {
    resetJobs();
    $q = makeQueue();
    $id = $q->push(new SimpleJob('hello'));

    assertSame(32, strlen($id));
    assertSame(1, $q->size('default'));
});

test('Queue: pop job را از queue برمی‌دارد و attempts را زیاد می‌کند', function () {
    resetJobs();
    $q = makeQueue();
    $q->push(new SimpleJob('a'));

    $payload = $q->driver()->pop('default');

    assertTrue($payload !== null);
    assertSame(1, $payload['attempts']);
    assertSame(0, $q->size('default'));
    assertSame('default', $payload['queue']);
});

test('Queue: pop از queue خالی null می‌دهد', function () {
    $q = makeQueue();
    assertNull($q->driver()->pop('default'));
});

test('Queue: size صحیح برای چند job', function () {
    resetJobs();
    $q = makeQueue();
    $q->push(new SimpleJob('a'));
    $q->push(new SimpleJob('b'));
    $q->push(new SimpleJob('c'));

    assertSame(3, $q->size('default'));
});

test('Queue: clear همه را پاک می‌کند', function () {
    resetJobs();
    $q = makeQueue();
    $q->push(new SimpleJob('a'));
    $q->push(new SimpleJob('b'));

    $q->clear('default');
    assertSame(0, $q->size('default'));
});

test('Queue: peek بدون حذف', function () {
    resetJobs();
    $q = makeQueue();
    $q->push(new SimpleJob('a'));
    $q->push(new SimpleJob('b'));

    $items = $q->driver()->peek('default', 5);

    assertSame(2, count($items));
    assertSame(2, $q->size('default'));   // هنوز همون ۲
});

test('Queue: delete بعد از pop', function () {
    resetJobs();
    $q = makeQueue();
    $q->push(new SimpleJob('a'));

    $payload = $q->driver()->pop('default');
    $q->driver()->delete($payload['id']);

    assertSame(0, $q->size('default'));
});

// ═══════════════════════════════════════════
// ۲۱.۲ — Priority با چند queue
// ═══════════════════════════════════════════

test('Queue: چند queue مستقل', function () {
    resetJobs();
    $q = makeQueue();
    $q->push(new SimpleJob('h'), 'high');
    $q->push(new SimpleJob('d'), 'default');
    $q->push(new SimpleJob('l'), 'low');

    assertSame(1, $q->size('high'));
    assertSame(1, $q->size('default'));
    assertSame(1, $q->size('low'));
});

test('Queue: job->queue تعیین می‌کند کدام queue', function () {
    resetJobs();
    $q = makeQueue();

    $q->push(new HighPriorityJob('auto'));

    assertSame(1, $q->size('high'));
    assertSame(0, $q->size('default'));
});

test('Queue: push با پارامتر queue، job->queue را override می‌کند', function () {
    resetJobs();
    $q = makeQueue();

    // HighPriorityJob پیش‌فرض high است، ولی override می‌کنیم به default
    $q->push(new HighPriorityJob('override'), 'default');

    assertSame(1, $q->size('default'));
    assertSame(0, $q->size('high'));
});

// ═══════════════════════════════════════════
// ۲۱.۳ — Delayed Jobs
// ═══════════════════════════════════════════

test('Queue: delayed job فوراً pop نمی‌شود', function () {
    resetJobs();
    $q = makeQueue();
    $q->push(new SimpleJob('delayed'), 'default', 3600);

    assertNull($q->driver()->pop('default'));
    assertSame(1, $q->size('default'));   // هنوز تو queue هست
});

test('Queue: delayed job بعد از زمان معین available می‌شود', function () {
    resetJobs();
    $q = makeQueue();
    $q->push(new SimpleJob('soon'), 'default', 1);

    assertSame(1, $q->size('default'));
    sleep(2);

    $payload = $q->driver()->pop('default');
    assertTrue($payload !== null);
});

// ═══════════════════════════════════════════
// ۲۱.۴ — Worker
// ═══════════════════════════════════════════

test('Worker: یک job را پردازش می‌کند', function () {
    resetJobs();
    $q = makeQueue();
    $q->push(new SimpleJob('first'));

    $result = $q->worker()->work(maxJobs: 1);

    assertSame(1, $result['processed']);
    assertSame(0, $result['failed']);
    assertSame(['first'], SimpleJob::$log);
    assertSame(0, $q->size('default'));
});

test('Worker: چند job را پردازش می‌کند', function () {
    resetJobs();
    $q = makeQueue();
    $q->push(new SimpleJob('a'));
    $q->push(new SimpleJob('b'));
    $q->push(new SimpleJob('c'));

    $result = $q->worker()->work(maxJobs: 3);

    assertSame(3, $result['processed']);
    assertSame(['a', 'b', 'c'], SimpleJob::$log);
    assertSame(0, $q->size('default'));
});

test('Worker: priority — اول high بعد default بعد low', function () {
    resetJobs();
    $q = makeQueue();
    $q->push(new LowPriorityJob('low'));
    $q->push(new HighPriorityJob('high'));
    $q->push(new SimpleJob('default'));

    $q->worker(queues: ['high', 'default', 'low'])->work(maxJobs: 3);

    assertSame(['high', 'default', 'low'], SimpleJob::$log);
});

test('Worker: maxJobs محدودیت را رعایت می‌کند', function () {
    resetJobs();
    $q = makeQueue();
    for ($i = 0; $i < 5; $i++) {
        $q->push(new SimpleJob("job-$i"));
    }

    $result = $q->worker()->work(maxJobs: 2);

    assertSame(2, $result['processed']);
    assertSame(3, $q->size('default'));
});

test('Worker: once فقط یک job پردازش می‌کند', function () {
    resetJobs();
    $q = makeQueue();
    $q->push(new SimpleJob('a'));
    $q->push(new SimpleJob('b'));

    $result = $q->worker()->work(once: true);

    assertSame(1, $result['processed']);
    assertSame(1, $q->size('default'));
});

test('Worker: queue خالی — once فوراً برمی‌گردد', function () {
    resetJobs();
    $q = makeQueue();

    $result = $q->worker()->work(once: true);

    assertSame(0, $result['processed']);
    assertSame(0, $result['failed']);
});

// ═══════════════════════════════════════════
// ۲۱.۵ — Retry Logic
// ═══════════════════════════════════════════

test('Retry: attempts افزایش می‌یابد', function () {
    resetJobs();
    $q = makeQueue();
    $q->push(new SimpleJob('attempt'));

    $p1 = $q->driver()->pop('default');
    assertSame(1, $p1['attempts']);

    $q->driver()->release($p1['id'], $p1, 0);

    $p2 = $q->driver()->pop('default');
    assertSame(2, $p2['attempts']);
});

test('Retry: job بعد از خطا دوباره تو queue قرار می‌گیرد', function () {
    resetJobs();
    $q = makeQueue();
    $q->push(new AlwaysFailingJob());

    // تلاش اول
    $result = $q->worker()->work(maxJobs: 1);
    assertSame(1, $result['failed']);
    assertSame(1, $q->size('default'));   // برگشت به queue
});

test('Retry: job بعد از موفقیت از queue حذف می‌شود', function () {
    resetJobs();
    FailingJob::$maxAttempts = 2;
    $q = makeQueue();
    $q->push(new FailingJob());

    // تلاش اول — fail
    sleep(2);
    $q->worker()->work(maxJobs: 1);
    assertSame(1, $q->size('default'));

    // تلاش دوم — موفق
    sleep(2);
    $q->worker()->work(maxJobs: 1);
    assertSame(0, $q->size('default'));
    assertTrue(in_array('FailingJob-success', SimpleJob::$log));
});

// ═══════════════════════════════════════════
// ۲۱.۶ — Failed Jobs
// ═══════════════════════════════════════════

test('Failed: job بعد از همه retryها در failed_jobs ذخیره می‌شود', function () {
    resetJobs();
    cleanFailed();

    $q = makeQueue();
    $q->push(new AlwaysFailingJob());

    // tries=2 — دو بار تلاش
    sleep(2);
    $q->worker()->work(maxJobs: 1);
    sleep(3);
    $q->worker()->work(maxJobs: 1);

    assertSame(1, $q->failed()->count());
    assertSame(0, $q->size('default'));
    assertTrue(in_array('AlwaysFailingJob-failed', SimpleJob::$log));
});

test('Failed: find با id', function () {
    $failed = makeQueue()->failed();
    $all = $failed->all();
    assertTrue(count($all) >= 1);

    $id  = $all[0]['id'];
    $row = $failed->find($id);

    assertSame($id, $row['id']);
    assertTrue(strlen($row['exception']) > 0);
});

test('Failed: forget یکی را پاک می‌کند', function () {
    $failed = makeQueue()->failed();
    $all = $failed->all();
    $id  = $all[0]['id'];

    $failed->forget($id);
    assertNull($failed->find($id));
});

test('Failed: flush همه را پاک می‌کند', function () {
    $failed = makeQueue()->failed();
    $failed->flush();

    assertSame(0, $failed->count());
});

test('Failed: all با limit', function () {
    cleanFailed();
    $failed = makeQueue()->failed();

    // دو تا fail بساز
    $q = makeQueue();
    $q->push(new AlwaysFailingJob());
    $q->push(new AlwaysFailingJob());

    sleep(2);
    $q->worker()->work(maxJobs: 2);
    sleep(3);
    $q->worker()->work(maxJobs: 2);

    $rows = $failed->all(limit: 1);
    assertSame(1, count($rows));
});

// ═══════════════════════════════════════════
// ۲۱.۷ — File Driver
// ═══════════════════════════════════════════

test('File: push و worker', function () {
    resetJobs();
    $path = sys_get_temp_dir() . '/omni_queue_' . uniqid();

    $q = new QueueManager(
        [
            'default'      => 'file',
            'failed_table' => 'failed_jobs',
            'stores' => [
                'file' => ['driver' => 'file', 'path' => $path, 'prefix' => 'test_'],
            ],
        ],
        Database::getInstance()
    );

    $q->push(new SimpleJob('file-test'));
    assertSame(1, $q->size('default'));

    $q->worker()->work(maxJobs: 1);

    assertSame(['file-test'], SimpleJob::$log);
    assertSame(0, $q->size('default'));
});

test('File: persist بین دو instance', function () {
    resetJobs();
    $path = sys_get_temp_dir() . '/omni_queue_persist_' . uniqid();

    $config = [
        'default'      => 'file',
        'failed_table' => 'failed_jobs',
        'stores' => [
            'file' => ['driver' => 'file', 'path' => $path, 'prefix' => ''],
        ],
    ];

    $q1 = new QueueManager($config, Database::getInstance());
    $q1->push(new SimpleJob('persist'));

    $q2 = new QueueManager($config, Database::getInstance());
    assertSame(1, $q2->size('default'));
});

test('File: delayed job فوراً pop نمی‌شود', function () {
    resetJobs();
    $path = sys_get_temp_dir() . '/omni_queue_delay_' . uniqid();

    $q = new QueueManager(
        [
            'default'      => 'file',
            'failed_table' => 'failed_jobs',
            'stores' => [
                'file' => ['driver' => 'file', 'path' => $path, 'prefix' => ''],
            ],
        ],
        Database::getInstance()
    );

    $q->push(new SimpleJob('delayed'), 'default', 3600);
    assertSame(1, $q->size('default'));
    assertNull($q->driver()->pop('default'));
});

test('File: clear همه را پاک می‌کند', function () {
    resetJobs();
    $path = sys_get_temp_dir() . '/omni_queue_clear_' . uniqid();

    $q = new QueueManager(
        [
            'default'      => 'file',
            'failed_table' => 'failed_jobs',
            'stores' => [
                'file' => ['driver' => 'file', 'path' => $path, 'prefix' => ''],
            ],
        ],
        Database::getInstance()
    );

    $q->push(new SimpleJob('a'));
    $q->push(new SimpleJob('b'));
    $q->clear('default');

    assertSame(0, $q->size('default'));
});

// ═══════════════════════════════════════════
// ۲۱.۸ — Integration
// ═══════════════════════════════════════════

test('Integration: dispatch از Controller pattern', function () {
    resetJobs();
    $q = makeQueue();

    // شبیه‌سازی Controller
    $q->push(new SimpleJob('welcome'), 'high', 0);
    $q->push(new AlwaysFailingJob(), 'low', 0);

    $result = $q->worker()->work(maxJobs: 2);

    assertTrue($result['processed'] >= 1);
    assertTrue(in_array('welcome', SimpleJob::$log));
});

test('Integration: worker در حلقه (پردازش پیوسته)', function () {
    resetJobs();
    $q = makeQueue();

    for ($i = 0; $i < 10; $i++) {
        $q->push(new SimpleJob("batch-$i"));
    }

    $q->worker()->work(maxJobs: 10);

    assertSame(10, count(SimpleJob::$log));
    assertSame(0, $q->size('default'));
});

test('Integration: recoverStale روی ArrayDriver وجود ندارد', function () {
    // ArrayDriver نیازی به recoverStale ندارد چون همه‌چیز in-memory است
    $q = makeQueue();
    assertFalse(method_exists($q->driver(), 'recoverStale'));
});

report();