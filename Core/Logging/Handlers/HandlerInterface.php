<?php
declare(strict_types=1);

namespace Core\Logging\Handlers;

interface HandlerInterface
{
    /**
     * @param string $level   سطح لاگ
     * @param string $message پیام
     * @param array  $context داده‌ها
     * @param string $channel نام کانال
     */
    public function handle(string $level, string $message, array $context, string $channel): void;

    public function getMinLevel(): string;
}