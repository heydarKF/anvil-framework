<?php

declare(strict_types=1);

namespace Core\Storage\Drivers;

use Core\Exceptions\StorageException;
use Core\Storage\StorageResult;
use Core\Validation\UploadedFile;

class LocalDriver implements DriverInterface
{
    /** MIME → extension معتبر */
    private const MIME_EXTENSIONS = [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/gif'       => 'gif',
        'image/webp'      => 'webp',
        'image/svg+xml'   => 'svg',
        'image/bmp'       => 'bmp',
        'application/pdf' => 'pdf',
        'application/zip' => 'zip',
        'application/json' => 'json',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'text/plain'      => 'txt',
        'text/csv'        => 'csv',
        'video/mp4'       => 'mp4',
        'audio/mpeg'      => 'mp3',
    ];

    public function __construct(
        private string $name,
        private string $root,
        private bool $public = false,
        private string $urlPrefix = '/uploads',
        private int $sharding = 2
    ) {
        $this->root = rtrim($root, '/');

        if (!is_dir($this->root)) {
            @mkdir($this->root, 0775, true);
        }

        if ($this->public) {
            $this->ensureSecurityHtaccess();
        }
    }

    // ═══════════════════════════════════════════
    // Store
    // ═══════════════════════════════════════════

    public function store(UploadedFile $file, string $dir = '', ?string $name = null): StorageResult
    {
        if (!$file->isValid()) {
            throw new StorageException('Uploaded file is not valid.');
        }

        $mime = $file->getMimeType();
        $ext  = $this->extensionFor($mime, $file->getExtension());

        // Validate the target directory against path traversal.
        $this->assertSafePath($dir);

        // نام تصادفی — هیچ ورودی از کاربر
        $base = $name ?? bin2hex(random_bytes(16));
        $base = preg_replace('/[^a-z0-9_\-]/i', '', $base);
        if ($base === '') $base = bin2hex(random_bytes(16));

        // Sharding: مسیر درختی
        $relative = $this->applySharding($base, $dir, $ext);

        $absolute = $this->absolutePath($relative);
        $targetDir = dirname($absolute);

        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }

        // Atomic move
        if (!@move_uploaded_file($file->getPath(), $absolute)) {
            // Fallback (CLI/test)
            if (!@rename($file->getPath(), $absolute)) {
                throw StorageException::cannotWrite($relative);
            }
        }

        @chmod($absolute, 0644);

        return new StorageResult(
            disk: $this->name,
            path: $relative,
            url: $this->url($relative),
            size: (int) @filesize($absolute),
            mime: $mime,
            originalName: $file->getOriginalName()
        );
    }

    // ═══════════════════════════════════════════
    // Basic
    // ═══════════════════════════════════════════

    public function put(string $path, string $content): bool
    {
        $this->assertSafePath($path);
        $absolute = $this->absolutePath($path);
        $dir = dirname($absolute);

        if (!is_dir($dir)) @mkdir($dir, 0775, true);

        $tmp = $absolute . '.writing.' . getmypid();

        if (@file_put_contents($tmp, $content) === false) {
            return false;
        }

        if (!@rename($tmp, $absolute)) {
            @unlink($tmp);
            return false;
        }

        @chmod($absolute, 0644);
        return true;
    }

    public function get(string $path): ?string
    {
        $this->assertSafePath($path);
        $absolute = $this->absolutePath($path);

        if (!is_file($absolute)) return null;

        $content = @file_get_contents($absolute);
        return $content === false ? null : $content;
    }

    public function exists(string $path): bool
    {
        $this->assertSafePath($path);
        return is_file($this->absolutePath($path));
    }

    public function delete(string $path): bool
    {
        $this->assertSafePath($path);
        $absolute = $this->absolutePath($path);

        if (is_link($absolute)) {
            return @unlink($absolute);
        }

        if (!is_file($absolute)) return true;

        return @unlink($absolute);
    }

    public function deleteDirectory(string $dir): bool
    {
        $this->assertSafePath($dir);
        $absolute = $this->absolutePath($dir);

        if (!is_dir($absolute)) return true;

        return $this->rrmdir($absolute);
    }

    public function makeDirectory(string $dir): bool
    {
        $this->assertSafePath($dir);
        $absolute = $this->absolutePath($dir);

        if (is_dir($absolute)) return true;

        return @mkdir($absolute, 0775, true);
    }

    public function files(string $dir = ''): array
    {
        $this->assertSafePath($dir);
        $absolute = $dir === '' ? $this->root : $this->absolutePath($dir);

        if (!is_dir($absolute)) return [];

        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($absolute, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (!$file->isFile()) continue;

            // skip dot files (مثل .htaccess)
            if (str_starts_with($file->getFilename(), '.')) continue;

            $relative = substr($file->getPathname(), strlen($this->root) + 1);
            $files[] = str_replace('\\', '/', $relative);
        }

        return $files;
    }

    public function size(string $path): int
    {
        $this->assertSafePath($path);
        $absolute = $this->absolutePath($path);
        return is_file($absolute) ? (int) @filesize($absolute) : 0;
    }

    public function mimeType(string $path): ?string
    {
        $this->assertSafePath($path);
        $absolute = $this->absolutePath($path);

        if (!is_file($absolute) || !function_exists('finfo_open')) return null;

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $absolute) ?: null;
        // finfo_close() deprecated در PHP 8.5 — حذف شد

        return $mime;
    }
    
    public function lastModified(string $path): int
    {
        $this->assertSafePath($path);
        $absolute = $this->absolutePath($path);
        return is_file($absolute) ? (int) @filemtime($absolute) : 0;
    }

    public function absolutePath(string $path): string
    {
        $path = ltrim($path, '/');
        return $this->root . '/' . $path;
    }

    public function url(string $path): ?string
    {
        if (!$this->public) return null;

        $path = ltrim($path, '/');
        return rtrim($this->urlPrefix, '/') . '/' . $path;
    }

    public function copy(string $from, string $to): bool
    {
        $this->assertSafePath($from);
        $this->assertSafePath($to);

        $src = $this->absolutePath($from);
        $dst = $this->absolutePath($to);

        if (!is_file($src)) return false;

        $dir = dirname($dst);
        if (!is_dir($dir)) @mkdir($dir, 0775, true);

        return @copy($src, $dst);
    }

    public function move(string $from, string $to): bool
    {
        $this->assertSafePath($from);
        $this->assertSafePath($to);

        $src = $this->absolutePath($from);
        $dst = $this->absolutePath($to);

        if (!is_file($src)) return false;

        $dir = dirname($dst);
        if (!is_dir($dir)) @mkdir($dir, 0775, true);

        return @rename($src, $dst);
    }

    public function getName(): string
    {
        return $this->name;
    }
    public function isPublic(): bool
    {
        return $this->public;
    }

    // ═══════════════════════════════════════════
    // Security
    // ═══════════════════════════════════════════

    /**
     * چک امنیتی مسیر.
     * - بدون ..
     * - بدون مسیر مطلق
     * - بدون null byte
     */
    private function assertSafePath(string $path): void
    {
        if ($path === '') return;

        if (str_contains($path, "\0")) {
            throw StorageException::pathTraversal($path);
        }

        if (str_contains($path, '..')) {
            throw StorageException::pathTraversal($path);
        }

        if (str_starts_with($path, '/') || preg_match('#^[A-Za-z]:#', $path)) {
            throw StorageException::pathTraversal($path);
        }
    }

    private function ensureSecurityHtaccess(): void
    {
        $htaccess = $this->root . '/.htaccess';

        if (is_file($htaccess)) return;

        $content = <<<'HTACCESS'
# Anvil — Uploads security
<FilesMatch "\.(php|phtml|phar|php3|php4|php5|php7|php8|inc|htaccess|htpasswd|sh|bash|bat|cmd|exe|pl|py|cgi|asp|aspx|jsp)$">
    Require all denied
</FilesMatch>

<IfModule mod_headers.c>
    Header set X-Content-Type-Options "nosniff"
    Header set Content-Security-Policy "default-src 'none'; img-src 'self'; media-src 'self'"
</IfModule>

# غیرفعال کردن PHP
<IfModule mod_php.c>
    php_flag engine off
</IfModule>

Options -ExecCGI -Indexes
HTACCESS;

        @file_put_contents($htaccess, $content);
    }

    private function extensionFor(string $mime, string $fallback): string
    {
        return self::MIME_EXTENSIONS[$mime] ?? strtolower($fallback);
    }

    private function applySharding(string $base, string $dir, string $ext): string
    {
        $parts = [];

        if ($dir !== '') {
            $parts[] = trim($dir, '/');
        }

        if ($this->sharding > 0) {
            $hash = md5($base);
            for ($i = 0; $i < $this->sharding; $i++) {
                $parts[] = substr($hash, $i * 2, 2);
            }
        }

        $parts[] = $base . ($ext !== '' ? '.' . $ext : '');

        return implode('/', $parts);
    }

    private function rrmdir(string $dir): bool
    {
        if (!is_dir($dir)) return true;

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }

        return @rmdir($dir);
    }
}
