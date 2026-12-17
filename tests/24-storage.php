<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/helpers.php';

use Core\Storage\StorageManager;
use Core\Storage\Image;
use Core\Validation\UploadedFile;
use Core\Exceptions\StorageException;

echo "\n📦 فاز ۲۴: Storage\n";

function makeStorage(): array
{
    $base = sys_get_temp_dir() . '/omni_storage_' . uniqid();
    @mkdir($base, 0777, true);
    @mkdir($base . '/public', 0777, true);
    @mkdir($base . '/private', 0777, true);

    $manager = new StorageManager([
        'default' => 'public',
        'disks' => [
            'public' => [
                'driver'   => 'local',
                'root'     => $base . '/public',
                'url'      => '/uploads',
                'public'   => true,
                'sharding' => 2,
            ],
            'private' => [
                'driver'   => 'local',
                'root'     => $base . '/private',
                'public'   => false,
                'sharding' => 0,
            ],
            'noshard' => [
                'driver'   => 'local',
                'root'     => $base . '/public',
                'url'      => '/uploads',
                'public'   => true,
                'sharding' => 0,
            ],
        ],
    ]);

    return [$manager, $base];
}

function cleanupDir(string $dir): void
{
    if (!is_dir($dir)) return;

    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($items as $item) {
        $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
    }
    @rmdir($dir);
}

// ═══════════════════════════════════════════
// put / get
// ═══════════════════════════════════════════

test('Storage: put و get', function () {
    [$s, $dir] = makeStorage();

    assertTrue($s->put('test.txt', 'hello world'));
    assertSame('hello world', $s->get('test.txt'));
    assertTrue($s->exists('test.txt'));

    cleanupDir($dir);
});

test('Storage: get فایل ناموجود null', function () {
    [$s, $dir] = makeStorage();
    assertNull($s->get('missing.txt'));
    cleanupDir($dir);
});

test('Storage: put با subdirectory', function () {
    [$s, $dir] = makeStorage();

    $s->put('a/b/c/file.txt', 'nested');
    assertTrue($s->exists('a/b/c/file.txt'));
    assertSame('nested', $s->get('a/b/c/file.txt'));

    cleanupDir($dir);
});

// ═══════════════════════════════════════════
// delete
// ═══════════════════════════════════════════

test('Storage: delete', function () {
    [$s, $dir] = makeStorage();

    $s->put('del.txt', 'x');
    assertTrue($s->exists('del.txt'));
    $s->delete('del.txt');
    assertFalse($s->exists('del.txt'));

    cleanupDir($dir);
});

test('Storage: delete فایل ناموجود true', function () {
    [$s, $dir] = makeStorage();
    assertTrue($s->delete('missing.txt'));
    cleanupDir($dir);
});

// ═══════════════════════════════════════════
// Store UploadedFile
// ═══════════════════════════════════════════

test('Storage: store فایل', function () {
    [$s, $dir] = makeStorage();

    $file = UploadedFile::fake('test.txt', 100, 'text/plain');
    $result = $s->store($file);

    assertSame('public', $result->disk);
    assertTrue(strlen($result->path) > 0);
    assertTrue($s->exists($result->path));
    assertSame(100, $result->size);

    cleanupDir($dir);
});

test('Storage: store با subdir', function () {
    [$s, $dir] = makeStorage();

    $file = UploadedFile::fake('test.txt', 50, 'text/plain');
    $result = $s->store($file, 'avatars');

    assertTrue(str_starts_with($result->path, 'avatars/'));

    cleanupDir($dir);
});

test('Storage: store نام فایل random', function () {
    [$s, $dir] = makeStorage();

    $file = UploadedFile::fake('original-name.txt', 100, 'text/plain');
    $result = $s->store($file);

    assertFalse(str_contains($result->path, 'original-name'));
    assertSame('original-name.txt', $result->originalName);

    cleanupDir($dir);
});

test('Storage: store دو فایل اسم یکتا', function () {
    [$s, $dir] = makeStorage();

    $file1 = UploadedFile::fake('a.txt', 100, 'text/plain');
    $file2 = UploadedFile::fake('a.txt', 100, 'text/plain');

    $r1 = $s->store($file1, 'noshard');
    $r2 = $s->store($file2, 'noshard');

    $s2 = $s->disk('noshard');
    assertTrue($s2->exists($r1->path));
    assertTrue($s2->exists($r2->path));
    assertNotSame($r1->path, $r2->path);

    cleanupDir($dir);
});

test('Storage: store با URL', function () {
    [$s, $dir] = makeStorage();

    $file = UploadedFile::fake('a.txt', 100, 'text/plain');
    $result = $s->store($file);

    assertTrue($result->url !== null);
    assertTrue(str_starts_with($result->url, '/uploads/'));

    cleanupDir($dir);
});

// ═══════════════════════════════════════════
// Sharding
// ═══════════════════════════════════════════

test('Storage: sharding دو سطح', function () {
    [$s, $dir] = makeStorage();

    $file = UploadedFile::fake('a.txt', 100, 'text/plain');
    $result = $s->store($file);

    $parts = explode('/', $result->path);
    assertSame(3, count($parts));
    assertSame(2, strlen($parts[0]));
    assertSame(2, strlen($parts[1]));

    cleanupDir($dir);
});

test('Storage: sharding صفر', function () {
    [$s, $dir] = makeStorage();

    $file2 = UploadedFile::fake('b.txt', 100, 'text/plain');
    $result2 = $s->disk('noshard')->store($file2);

    $parts = explode('/', $result2->path);
    assertSame(1, count($parts));

    cleanupDir($dir);
});

// ═══════════════════════════════════════════
// Public vs Private
// ═══════════════════════════════════════════

test('Storage: public disk URL دارد', function () {
    [$s, $dir] = makeStorage();

    $file = UploadedFile::fake('a.txt', 100, 'text/plain');
    $result = $s->disk('public')->store($file);

    assertTrue($result->url !== null);

    cleanupDir($dir);
});

test('Storage: private disk URL ندارد', function () {
    [$s, $dir] = makeStorage();

    $file = UploadedFile::fake('a.txt', 100, 'text/plain');
    $result = $s->disk('private')->store($file);

    assertNull($result->url);
    assertSame('private', $result->disk);

    cleanupDir($dir);
});

// ═══════════════════════════════════════════
// Security — Path Traversal
// ═══════════════════════════════════════════

test('Storage: path traversal با ..', function () {
    [$s, $dir] = makeStorage();

    $threw = false;
    try {
        $s->put('../etc/passwd', 'evil');
    } catch (StorageException) {
        $threw = true;
    }
    assertTrue($threw);

    cleanupDir($dir);
});

test('Storage: path traversal با مسیر مطلق', function () {
    [$s, $dir] = makeStorage();

    $threw = false;
    try {
        $s->put('/etc/passwd', 'evil');
    } catch (StorageException) {
        $threw = true;
    }
    assertTrue($threw);

    cleanupDir($dir);
});

test('Storage: null byte rejected', function () {
    [$s, $dir] = makeStorage();

    $threw = false;
    try {
        $s->put("file\0.php", 'evil');
    } catch (StorageException) {
        $threw = true;
    }
    assertTrue($threw);

    cleanupDir($dir);
});

// ═══════════════════════════════════════════
// Files list
// ═══════════════════════════════════════════

test('Storage: files لیست می‌ده', function () {
    [$s, $dir] = makeStorage();
    $disk = $s->disk('noshard');

    $disk->put('a.txt', 'a');
    $disk->put('b.txt', 'b');
    $disk->put('sub/c.txt', 'c');

    $files = $disk->files();
    assertSame(3, count($files));

    cleanupDir($dir);
});

test('Storage: files در subdir', function () {
    [$s, $dir] = makeStorage();
    $disk = $s->disk('noshard');

    $disk->put('sub/a.txt', 'a');
    $disk->put('sub/b.txt', 'b');
    $disk->put('other/c.txt', 'c');

    $files = $disk->files('sub');
    assertSame(2, count($files));

    cleanupDir($dir);
});

// ═══════════════════════════════════════════
// Directory
// ═══════════════════════════════════════════

test('Storage: makeDirectory', function () {
    [$s, $dir] = makeStorage();
    $disk = $s->disk('noshard');

    assertTrue($disk->makeDirectory('new-dir'));
    assertTrue(is_dir($dir . '/public/new-dir'));

    cleanupDir($dir);
});

test('Storage: deleteDirectory', function () {
    [$s, $dir] = makeStorage();
    $disk = $s->disk('noshard');

    $disk->put('todelete/a.txt', 'a');
    $disk->put('todelete/b.txt', 'b');

    $disk->deleteDirectory('todelete');
    assertFalse(is_dir($dir . '/public/todelete'));

    cleanupDir($dir);
});

// ═══════════════════════════════════════════
// Size / Mime
// ═══════════════════════════════════════════

test('Storage: size', function () {
    [$s, $dir] = makeStorage();

    $s->put('test.txt', 'hello');
    assertSame(5, $s->size('test.txt'));

    cleanupDir($dir);
});

test('Storage: mimeType', function () {
    [$s, $dir] = makeStorage();

    $s->put('test.txt', 'hello world');
    $mime = $s->mimeType('test.txt');

    assertTrue(str_contains($mime, 'text/'));

    cleanupDir($dir);
});

// ═══════════════════════════════════════════
// Image
// ═══════════════════════════════════════════

test('Image: open PNG', function () {
    [$s, $dir] = makeStorage();
    $disk = $s->disk('noshard');

    $file = UploadedFile::fakeImage('test.png');
    $result = $disk->store($file);

    $image = Image::open($dir . '/public/' . $result->path);

    assertSame(1, $image->width());
    assertSame(1, $image->height());
    assertSame('image/png', $image->mimeType());

    cleanupDir($dir);
});

test('Image: fit', function () {
    [$s, $dir] = makeStorage();

    $src = imagecreatetruecolor(100, 50);
    imagefill($src, 0, 0, imagecolorallocate($src, 255, 0, 0));
    $path = $dir . '/src.png';
    imagepng($src, $path);
    imagedestroy($src);

    $image = Image::open($path);
    $image->fit(50, 50);

    assertTrue($image->width() <= 50);
    assertTrue($image->height() <= 50);

    cleanupDir($dir);
});

test('Image: fill با crop', function () {
    [$s, $dir] = makeStorage();

    $src = imagecreatetruecolor(200, 100);
    imagefill($src, 0, 0, imagecolorallocate($src, 255, 0, 0));
    $path = $dir . '/src.png';
    imagepng($src, $path);
    imagedestroy($src);

    $image = Image::open($path);
    $image->fill(100, 100);

    assertSame(100, $image->width());
    assertSame(100, $image->height());

    cleanupDir($dir);
});

test('Image: resize', function () {
    [$s, $dir] = makeStorage();

    $src = imagecreatetruecolor(200, 100);
    $path = $dir . '/src.png';
    imagepng($src, $path);
    imagedestroy($src);

    $image = Image::open($path);
    $image->resize(50, 50);

    assertSame(50, $image->width());
    assertSame(50, $image->height());

    cleanupDir($dir);
});

test('Image: scale', function () {
    [$s, $dir] = makeStorage();

    $src = imagecreatetruecolor(100, 100);
    $path = $dir . '/src.png';
    imagepng($src, $path);
    imagedestroy($src);

    $image = Image::open($path);
    $image->scale(0.5);

    assertSame(50, $image->width());
    assertSame(50, $image->height());

    cleanupDir($dir);
});

test('Image: save', function () {
    [$s, $dir] = makeStorage();

    $src = imagecreatetruecolor(100, 100);
    $path = $dir . '/src.png';
    imagepng($src, $path);
    imagedestroy($src);

    $image = Image::open($path);
    $image->fit(50, 50);

    $outPath = $dir . '/out.png';
    assertTrue($image->save($outPath));
    assertTrue(is_file($outPath));

    $check = getimagesize($outPath);
    assertSame(50, $check[0]);

    cleanupDir($dir);
});

// ═══════════════════════════════════════════
// storeImage با variants
// ═══════════════════════════════════════════

test('Storage: storeImage بدون variants', function () {
    [$s, $dir] = makeStorage();
    $disk = $s->disk('noshard');

    $file = UploadedFile::fakeImage('test.png');
    $result = $disk->store($file);

    assertTrue($result->url !== null);

    cleanupDir($dir);
});

test('Storage: storeImage با variants', function () {
    [$s, $dir] = makeStorage();

    $src = imagecreatetruecolor(100, 100);
    $tmpPath = $dir . '/temp.png';
    imagepng($src, $tmpPath);
    imagedestroy($src);

    $fakeUpload = new UploadedFile([
        'name'     => 'photo.png',
        'type'     => 'image/png',
        'tmp_name' => $tmpPath,
        'error'    => UPLOAD_ERR_OK,
        'size'     => filesize($tmpPath),
    ]);

    $manager = new StorageManager([
        'default' => 'noshard',
        'disks' => [
            'noshard' => [
                'driver'   => 'local',
                'root'     => $dir . '/public',
                'url'      => '/uploads',
                'public'   => true,
                'sharding' => 0,
            ],
        ],
    ]);

    $result = $manager->storeImage($fakeUpload, '', [
        'thumb' => [50, 50, 'fill'],
        'small' => [30, 30, 'fit'],
    ]);

    assertTrue(isset($result->variants['thumb']));
    assertTrue(isset($result->variants['small']));
    assertTrue(str_contains($result->variants['thumb']['path'], '_thumb'));

    cleanupDir($dir);
});

// ═══════════════════════════════════════════
// copy / move
// ═══════════════════════════════════════════

test('Storage: copy', function () {
    [$s, $dir] = makeStorage();

    $s->put('a.txt', 'hello');
    $s->disk()->copy('a.txt', 'b.txt');

    assertSame('hello', $s->get('b.txt'));
    assertTrue($s->exists('a.txt'));

    cleanupDir($dir);
});

test('Storage: move', function () {
    [$s, $dir] = makeStorage();

    $s->put('a.txt', 'hello');
    $s->disk()->move('a.txt', 'b.txt');

    assertFalse($s->exists('a.txt'));
    assertTrue($s->exists('b.txt'));

    cleanupDir($dir);
});

// ═══════════════════════════════════════════
// htaccess
// ═══════════════════════════════════════════

test('Storage: htaccess ساخته می‌شود', function () {
    [$s, $dir] = makeStorage();

    // lazy loading → دسترسی باعث ساخت می‌شه
    $s->disk('public');

    assertTrue(is_file($dir . '/public/.htaccess'));
    $content = file_get_contents($dir . '/public/.htaccess');
    assertTrue(str_contains($content, 'php'));

    cleanupDir($dir);
});

test('Storage: private disk htaccess نداره', function () {
    [$s, $dir] = makeStorage();

    $s->disk('private');

    assertFalse(is_file($dir . '/private/.htaccess'));

    cleanupDir($dir);
});

// ═══════════════════════════════════════════
// disk not configured
// ═══════════════════════════════════════════

test('Storage: disk ناموجود خطا', function () {
    [$s, $dir] = makeStorage();

    $threw = false;
    try {
        $s->disk('missing');
    } catch (StorageException) {
        $threw = true;
    }
    assertTrue($threw);

    cleanupDir($dir);
});

// ═══════════════════════════════════════════
// StorageResult
// ═══════════════════════════════════════════

test('StorageResult: toArray', function () {
    [$s, $dir] = makeStorage();

    $file = UploadedFile::fake('test.txt', 100, 'text/plain');
    $result = $s->store($file);

    $arr = $result->toArray();

    assertTrue(isset($arr['path']));
    assertTrue(isset($arr['url']));
    assertTrue(isset($arr['disk']));
    assertSame('public', $arr['disk']);

    cleanupDir($dir);
});

// ═══════════════════════════════════════════
// result->variant() helper
// ═══════════════════════════════════════════

test('StorageResult: variant()', function () {
    [$s, $dir] = makeStorage();

    $src = imagecreatetruecolor(100, 100);
    $tmpPath = $dir . '/temp.png';
    imagepng($src, $tmpPath);
    imagedestroy($src);

    $fakeUpload = new UploadedFile([
        'name'     => 'photo.png',
        'type'     => 'image/png',
        'tmp_name' => $tmpPath,
        'error'    => UPLOAD_ERR_OK,
        'size'     => filesize($tmpPath),
    ]);

    $manager = new StorageManager([
        'default' => 'noshard',
        'disks' => [
            'noshard' => [
                'driver'   => 'local',
                'root'     => $dir . '/public',
                'url'      => '/uploads',
                'public'   => true,
                'sharding' => 0,
            ],
        ],
    ]);

    $result = $manager->storeImage($fakeUpload, '', [
        'thumb' => [50, 50, 'fill'],
    ]);

    assertTrue($result->variant('thumb') !== null);
    assertNull($result->variant('missing'));

    cleanupDir($dir);
});

// ═══════════════════════════════════════════
// Extension از MIME
// ═══════════════════════════════════════════

test('Storage: extension از MIME', function () {
    [$s, $dir] = makeStorage();
    $disk = $s->disk('noshard');

    // فایل واقعی PNG — MIME مشخص می‌شه image/png
    $file = UploadedFile::fakeImage('weird-file.xyz');
    $result = $disk->store($file);

    // پسوند باید png باشه (از MIME)، نه xyz
    assertTrue(str_ends_with($result->path, '.png'));

    cleanupDir($dir);
});

report();