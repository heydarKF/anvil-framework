<?php
declare(strict_types=1);

namespace Core\Exceptions;

class ValidationException extends AppException
{
    public function __construct(
        private array $errors = [],
        string $message = 'داده‌های ورودی نامعتبر است'
    ) {
        parent::__construct($message, 422);
    }

    public function getErrors(): array { return $this->errors; }

    public function logLevel(): string
    {
        return 'warning';
    }
}