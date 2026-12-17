<?php
declare(strict_types=1);

namespace Core\Exceptions;

class DatabaseException extends AppException
{
    public function logLevel(): string { return 'critical'; }
}