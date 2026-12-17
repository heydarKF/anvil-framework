<?php
declare(strict_types=1);

namespace Core\Exceptions;

class NotFoundException extends AppException
{
    public function __construct(string $message = 'یافت نشد')
    {
        parent::__construct($message, 404);
    }

    public function logLevel(): string { return 'warning'; }
}