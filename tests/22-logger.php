<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';

use Core\Logging\LogManager;
use Core\Logging\LogLevel;
use Core\Logging\Formatters\JsonFormatter;
use Core\Logging\Formatters\LineFormatter;
use Core\Logging\Handlers\NullHandler;
use Core\Exceptions\{ValidationException, NotFoundException};
use Core\Errors\DebugBar;

echo "\n📦 فاز ۲۲: Logger + Errors\n";

function tempLogDir(): string
{
    $dir = sys_get_temp_dir() . '/omni_log_' . uniqid();
    @mkdir($dir, 0777, true);
    return $dir;
}

// ═══════════════════════════════════════════
// LogLevel
// ═══════════════════════════════════════════

test('LogLevel: weight درست', function () {
    assertSame(0, LogLevel::weight('emergency'));
    assertSame(3, LogLevel::weight('error'));
    assertSame(7, LogLevel::weight('debug'));
});

test('LogLevel: isAtLeast', function () {
    assertTrue(LogLevel::isAtLeast('error', 'debug'));      // error مهم‌تر از debug
    assertTrue(LogLevel::isAtLeast('error', 'warning'));    // error مهم‌تر از warning
    assertFalse(LogLevel::isAtLeast('debug', 'error'));     // debug کم‌اهمیت‌تر
    assertTrue(LogLevel::isAtLeast('error', 'error'));
});

// ═══════════════════════════════════════════
// Formatters
// ═══════════════════════════════════════════

test('LineFormatter: فرمت درست', function () {
    $f = new LineFormatter();
    $out = $f->format('info', 'User logged in', ['user_id' => 5], 'auth');

    assertTrue(strpos($out, 'auth.INFO') !== false);
    assertTrue(strpos($out, 'User logged in') !== false);
    assertTrue(strpos($out, '"user_id":5') !== false);
});

test('LineFormatter: جایگزینی {key}', function () {
    $f = new LineFormatter();
    $out = $f->format('info', 'Hello {name}, you are {age}', ['name' => 'Ali', 'age' => 30], 'app');

    assertTrue(strpos($out, 'Hello Ali, you are 30') !== false);
});

test('JsonFormatter: خروجی JSON معتبر', function () {
    $f = new JsonFormatter();
    $out = $f->format('error', 'Something failed', ['code' => 500], 'app');

    $decoded = json_decode($out, true);
    assertTrue(is_array($decoded));
    assertSame('ERROR', $decoded['level']);
    assertSame('app', $decoded['channel']);
    assertSame('Something failed', $decoded['message']);
    assertSame(500, $decoded['context']['code']);
});

// ═══════════════════════════════════════════
// Logger + Handlers
// ═══════════════════════════════════════════

test('Logger: info در فایل ثبت می‌شود', function () {
    $dir  = tempLogDir();
    $path = $dir . '/test.log';

    $logger = new \Core\Logging\Logger('test', [
        new \Core\Logging\Handlers\SingleFileHandler($path, LogLevel::DEBUG),
    ]);

    $logger->info('Test message', ['key' => 'value']);

    assertTrue(file_exists($path));
    $content = file_get_contents($path);
    assertTrue(strpos($content, 'Test message') !== false);
    assertTrue(strpos($content, 'test.INFO') !== false);
});

test('Logger: level threshold', function () {
    $dir  = tempLogDir();
    $path = $dir . '/test.log';

    $logger = new \Core\Logging\Logger('test', [
        new \Core\Logging\Handlers\SingleFileHandler($path, LogLevel::WARNING),
    ]);

    $logger->debug('should not appear');
    $logger->info('also not');
    $logger->warning('should appear');
    $logger->error('also appear');

    $content = file_get_contents($path);
    assertFalse(strpos($content, 'should not appear') !== false);
    assertFalse(strpos($content, 'also not') !== false);
    assertTrue(strpos($content, 'should appear') !== false);
    assertTrue(strpos($content, 'also appear') !== false);
});

test('Logger: NullHandler چیزی نمی‌نویسه', function () {
    $logger = new \Core\Logging\Logger('null', [new NullHandler()]);
    $logger->error('nothing happens');
    assertTrue(true);   // فقط خطا نده
});

// ═══════════════════════════════════════════
// LogManager
// ═══════════════════════════════════════════

test('LogManager: channel()', function () {
    $dir = tempLogDir();
    $m = new LogManager([
        'default' => 'app',
        'channels' => [
            'app' => ['driver' => 'single', 'path' => $dir . '/app.log'],
        ],
    ]);

    $logger = $m->channel('app');
    assertInstanceOf(\Core\Logging\Logger::class, $logger);
    assertSame('app', $logger->getChannel());
});

test('LogManager: default channel', function () {
    $dir = tempLogDir();
    $m = new LogManager([
        'default' => 'app',
        'channels' => [
            'app' => ['driver' => 'single', 'path' => $dir . '/app.log'],
        ],
    ]);

    assertSame('app', $m->channel()->getChannel());
});

test('LogManager: channel ناموجود خطا', function () {
    $m = new LogManager(['channels' => []]);
    $threw = false;
    try {
        $m->channel('missing');
    } catch (\RuntimeException) {
        $threw = true;
    }
    assertTrue($threw);
});

test('LogManager: DailyFileHandler', function () {
    $dir = tempLogDir();
    $m = new LogManager([
        'default' => 'app',
        'channels' => [
            'app' => [
                'driver' => 'daily',
                'path'   => $dir,
                'prefix' => 'daily',
            ],
        ],
    ]);

    $m->info('daily test');

    $file = $dir . '/daily-' . date('Y-m-d') . '.log';
    assertTrue(file_exists($file));
    assertTrue(strpos(file_get_contents($file), 'daily test') !== false);
});

test('LogManager: shortcuts روی default', function () {
    $dir = tempLogDir();
    $m = new LogManager([
        'default' => 'app',
        'channels' => [
            'app' => ['driver' => 'single', 'path' => $dir . '/app.log'],
        ],
    ]);

    $m->error('shortcut test');
    assertTrue(strpos(file_get_contents($dir . '/app.log'), 'shortcut test') !== false);
});

// ═══════════════════════════════════════════
// Exceptions
// ═══════════════════════════════════════════

test('ValidationException: 422 و errors', function () {
    $e = new ValidationException([
        'email' => ['ایمیل الزامی است'],
    ]);

    assertSame(422, $e->getCode());
    assertSame('warning', $e->logLevel());
    assertTrue(isset($e->getErrors()['email']));
});

test('NotFoundException: 404', function () {
    $e = new NotFoundException('کاربر پیدا نشد');
    assertSame(404, $e->getCode());
    assertSame('کاربر پیدا نشد', $e->getMessage());
});

test('AppException: withContext', function () {
    $e = new \Core\Exceptions\AppException('boom');
    $e->withContext(['user_id' => 5, 'action' => 'delete']);

    assertSame(5, $e->getContext()['user_id']);
    assertSame('delete', $e->getContext()['action']);
});

// ═══════════════════════════════════════════
// DebugBar
// ═══════════════════════════════════════════

test('DebugBar: record query و log', function () {
    $bar = new DebugBar(enabled: true);

    DebugBar::recordQuery('SELECT * FROM users', [5], 12.5);
    $bar->handle('info', 'test log', [], 'app');

    $html = DebugBar::render();

    assertTrue(strpos($html, 'anvil-debugbar') !== false);
    assertTrue(strpos($html, 'SELECT * FROM users') !== false);
    assertTrue(strpos($html, 'test log') !== false);
});

test('DebugBar: وقتی disabled خروجی خالی', function () {
    $bar = new DebugBar(enabled: false);
    assertSame('', DebugBar::render());
});

// ═══════════════════════════════════════════
// Integration
// ═══════════════════════════════════════════

test('Integration: LogManager + multiple channels', function () {
    $dir = tempLogDir();
    $m = new LogManager([
        'default' => 'app',
        'channels' => [
            'app'  => ['driver' => 'single', 'path' => $dir . '/app.log'],
            'auth' => ['driver' => 'single', 'path' => $dir . '/auth.log'],
            'db'   => ['driver' => 'single', 'path' => $dir . '/db.log'],
        ],
    ]);

    $m->channel('app')->info('app message');
    $m->channel('auth')->info('auth message');
    $m->channel('db')->error('db error');

    assertTrue(strpos(file_get_contents($dir . '/app.log'),  'app message')  !== false);
    assertTrue(strpos(file_get_contents($dir . '/auth.log'), 'auth message') !== false);
    assertTrue(strpos(file_get_contents($dir . '/db.log'),   'db error')     !== false);
    assertFalse(strpos(file_get_contents($dir . '/app.log'), 'auth message') !== false);
});

test('Integration: context خودکار اضافه می‌شود', function () {
    $dir = tempLogDir();
    $logger = new \Core\Logging\Logger('app', [
        new \Core\Logging\Handlers\SingleFileHandler($dir . '/app.log'),
    ]);

    $logger->info('test');
    $content = file_get_contents($dir . '/app.log');

    // چون تو CLI هستیم، env=cli باید باشه
    assertTrue(strpos($content, '"env":"cli"') !== false);
});

report();