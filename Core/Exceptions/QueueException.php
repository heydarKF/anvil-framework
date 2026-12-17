<?php
declare(strict_types=1);

namespace Core\Exceptions;

class QueueException extends AppException
{
    public function logLevel(): string { return 'error'; }
}