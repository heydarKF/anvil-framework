<?php
declare(strict_types=1);

namespace Core\Exceptions;

class StorageException extends AppException
{
    public function logLevel(): string { return 'error'; }

    public static function notFound(string $path): self
    {
        return new self("File not found: {$path}", 404, null, ['path' => $path]);
    }

    public static function pathTraversal(string $path): self
    {
        return new self("Path traversal attempt: {$path}", 403, null, ['path' => $path]);
    }

    public static function cannotWrite(string $path, string $reason = ''): self
    {
        return new self(
            "Cannot write to: {$path}" . ($reason ? " ({$reason})" : ''),
            500,
            null,
            ['path' => $path]
        );
    }

    public static function diskNotConfigured(string $name): self
    {
        return new self("Storage disk [{$name}] not configured.", 500);
    }

    public static function gdMissing(): self
    {
        return new self('GD extension is required for image operations.', 500);
    }

    public static function unsupportedImage(string $path): self
    {
        return new self("Unsupported image format: {$path}", 400, null, ['path' => $path]);
    }
}