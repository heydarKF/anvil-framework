<?php
declare(strict_types=1);

namespace Core\Logging\Formatters;

class LineFormatter implements FormatterInterface
{
    public function __construct(
        private string $dateFormat = 'Y-m-d H:i:s',
        private bool $includeContext = true
    ) {}

    public function format(string $level, string $message, array $context, string $channel): string
    {
        $datetime = date($this->dateFormat);
        $level    = strtoupper($level);

        // جایگزینی {key} در پیام
        $message = $this->interpolate($message, $context);

        $line = "[{$datetime}] {$channel}.{$level}: {$message}";

        if ($this->includeContext && !empty($context)) {
            $json = json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $line .= " {$json}";
        }

        return $line;
    }

    /**
     * جایگزینی {key} → value از context (PSR-3)
     */
    private function interpolate(string $message, array $context): string
    {
        $replace = [];
        foreach ($context as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $replace['{' . $key . '}'] = (string) $value;
            }
        }
        return strtr($message, $replace);
    }
}