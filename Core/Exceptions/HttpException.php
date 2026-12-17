<?php
declare(strict_types=1);

namespace Core\Exceptions;

use RuntimeException;

class HttpException extends RuntimeException
{
    public function __construct(
        protected int $statusCode,
        string $message = '',
        protected array $headers = []
    ) {
        parent::__construct($message ?: self::defaultMessage($statusCode));
    }

    public function getStatusCode(): int { return $this->statusCode; }
    public function getHeaders(): array  { return $this->headers; }

    public static function notFound(string $message = 'صفحه یافت نشد'): self
    {
        return new self(404, $message);
    }

    public static function forbidden(string $message = 'دسترسی غیرمجاز'): self
    {
        return new self(403, $message);
    }

    public static function unauthorized(string $message = 'ابتدا وارد شوید'): self
    {
        return new self(401, $message);
    }

    public static function badRequest(string $message = 'درخواست نامعتبر'): self
    {
        return new self(400, $message);
    }

    protected static function defaultMessage(int $code): string
    {
        return match ($code) {
            400 => 'Bad Request',
            401 => 'Unauthorized',
            403 => 'Forbidden',
            404 => 'Not Found',
            405 => 'Method Not Allowed',
            419 => 'CSRF Token Mismatch',
            422 => 'Unprocessable Entity',
            429 => 'Too Many Requests',
            500 => 'Internal Server Error',
            default => 'HTTP Error',
        };
    }
}