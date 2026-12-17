<?php
declare(strict_types=1);

namespace Core\Logging\Handlers;

use Core\Logging\LogLevel;

class NullHandler implements HandlerInterface
{
    public function handle(string $level, string $message, array $context, string $channel): void
    {
        // هیچ کاری نمی‌کنه — برای تست
    }

    public function getMinLevel(): string { return LogLevel::DEBUG; }
}