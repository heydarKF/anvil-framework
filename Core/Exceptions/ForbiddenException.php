<?php
declare(strict_types=1);

namespace Core\Exceptions;

class ForbiddenException extends AppException
{
    public function __construct(string $message = 'دسترسی غیرمجاز')
    {
        parent::__construct($message, 403);
    }
}