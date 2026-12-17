<?php
declare(strict_types=1);

namespace Core\Exceptions;

use RuntimeException;
use Throwable;

class AppException extends RuntimeException
{
    protected array $context = [];

    public function __construct(
        string $message = '',
        int $code = 0,
        ?Throwable $previous = null,
        array $context = []
    ) {
        parent::__construct($message, $code, $previous);
        $this->context = $context;
    }

    public function getContext(): array { return $this->context; }

    public function withContext(array $context): static
    {
        $this->context = array_merge($this->context, $context);
        return $this;
    }

    /**
     * سطح لاگ مناسب برای این exception.
     */
    public function logLevel(): string
    {
        return 'error';
    }
}