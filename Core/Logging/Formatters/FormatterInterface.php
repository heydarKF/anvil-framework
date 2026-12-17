<?php
declare(strict_types=1);

namespace Core\Logging\Formatters;

interface FormatterInterface
{
    /**
     * @param string $level      emergency|alert|...
     * @param string $message    پیام اصلی
     * @param array  $context    داده‌های اضافی
     * @param string $channel    نام کانال (app، auth، ...)
     */
    public function format(string $level, string $message, array $context, string $channel): string;
}