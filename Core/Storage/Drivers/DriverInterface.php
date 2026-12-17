<?php
declare(strict_types=1);

namespace Core\Storage\Drivers;

use Core\Storage\StorageResult;
use Core\Validation\UploadedFile;

interface DriverInterface
{
    /**
     * ذخیره فایل آپلودی با نام تصادفی.
     */
    public function store(UploadedFile $file, string $dir = '', ?string $name = null): StorageResult;

    /**
     * نوشتن محتوای خام.
     */
    public function put(string $path, string $content): bool;

    /**
     * خواندن محتوا. null اگه نبود.
     */
    public function get(string $path): ?string;

    public function exists(string $path): bool;

    public function delete(string $path): bool;

    public function deleteDirectory(string $dir): bool;

    public function makeDirectory(string $dir): bool;

    /**
     * لیست فایل‌های یه پوشه.
     */
    public function files(string $dir = ''): array;

    public function size(string $path): int;

    public function mimeType(string $path): ?string;

    public function lastModified(string $path): int;

    /**
     * مسیر مطلق روی دیسک.
     */
    public function absolutePath(string $path): string;

    /**
     * URL عمومی. null اگه private باشه.
     */
    public function url(string $path): ?string;

    public function copy(string $from, string $to): bool;

    public function move(string $from, string $to): bool;

    public function getName(): string;

    public function isPublic(): bool;
}