<?php
declare(strict_types=1);

namespace Core\Exceptions;

class UnauthorizedException extends AppException
{
    public function __construct(string $message = 'ابتدا وارد شوید')
    {
        parent::__construct($message, 401);
    }
}