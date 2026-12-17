<?php
declare(strict_types=1);

namespace Core\Logging\Formatters;

class JsonFormatter implements FormatterInterface
{
    public function format(string $level, string $message, array $context, string $channel): string
    {
        $record = [
            'datetime' => date('c'),
            'channel'  => $channel,
            'level'    => strtoupper($level),
            'message'  => $message,
            'context'  => $context,
        ];

        return json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}