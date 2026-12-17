<?php

declare(strict_types=1);

namespace Core\Validation;

class UploadedFile
{
    public function __construct(private array $file)
    {
        $this->file = array_merge([
            'name'     => '',
            'type'     => '',
            'tmp_name' => '',
            'error'    => UPLOAD_ERR_NO_FILE,
            'size'     => 0,
        ], $file);
    }

    public static function fromArray(array $files, string $key): ?self
    {
        if (!isset($files[$key])) return null;
        return new self($files[$key]);
    }

    public function isValid(): bool
    {
        if ($this->file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }

        $path = $this->file['tmp_name'] ?? '';
        if ($path === '') {
            return false;
        }

        // در HTTP: فایل آپلود‌شده
        if (is_uploaded_file($path)) {
            return true;
        }

        // در CLI/تست: فایل موقتی که ما خودمون ساختیم
        return is_file($path) && is_readable($path);
    }

    public function getError(): int
    {
        return (int) $this->file['error'];
    }

    public function getOriginalName(): string
    {
        return (string) $this->file['name'];
    }

    public function getClientMimeType(): string
    {
        return (string) $this->file['type'];
    }

    public function getPath(): string
    {
        return (string) $this->file['tmp_name'];
    }

    /** حجم به بایت */
    public function getSize(): int
    {
        return (int) $this->file['size'];
    }

    /** حجم به کیلوبایت (برای مقایسه با min/max) */
    public function getSizeInKb(): float
    {
        return $this->getSize() / 1024;
    }

    public function getExtension(): string
    {
        return strtolower(pathinfo($this->getOriginalName(), PATHINFO_EXTENSION));
    }

    /** MIME واقعی از فایل */
    public function getMimeType(): string
    {
        $path = $this->getPath();

        if (is_file($path) && function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime  = finfo_file($finfo, $path) ?: '';
            // finfo_close() deprecated در PHP 8.5 — حذف شد
            if ($mime !== '') return $mime;
        }

        return $this->getClientMimeType();
    }

    public function isImage(): bool
    {
        $imageMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml', 'image/bmp'];
        return in_array($this->getMimeType(), $imageMimes, true);
    }

    public function moveTo(string $destination): bool
    {
        if (!$this->isValid()) return false;

        $dir = dirname($destination);
        if (!is_dir($dir)) @mkdir($dir, 0777, true);

        return @move_uploaded_file($this->getPath(), $destination)
            || @rename($this->getPath(), $destination);
    }

    // ─── تست ───
    public static function fake(
        string $name = 'test.txt',
        int $size = 1024,
        string $mime = 'text/plain'
    ): self {
        $tmp = tempnam(sys_get_temp_dir(), 'omni_upload_');
        file_put_contents($tmp, str_repeat('x', $size));

        return new self([
            'name'     => $name,
            'type'     => $mime,
            'tmp_name' => $tmp,
            'error'    => UPLOAD_ERR_OK,
            'size'     => $size,
        ]);
    }

    public static function fakeImage(string $name = 'test.jpg', int $size = 0): self
    {
        // 1x1 transparent PNG — فایل معتبر واقعی
        $pngData = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk'
                . '+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        );

        $tmp = tempnam(sys_get_temp_dir(), 'omni_upload_');
        file_put_contents($tmp, $pngData);

        return new self([
            'name'     => $name,
            'type'     => 'image/png',
            'tmp_name' => $tmp,
            'error'    => UPLOAD_ERR_OK,
            'size'     => strlen($pngData),
        ]);
    }
}
