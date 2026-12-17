<?php
declare(strict_types=1);

namespace Core\Logging\Handlers;

use Core\Logging\Formatters\FormatterInterface;
use Core\Logging\Formatters\LineFormatter;
use Core\Logging\LogLevel;

abstract class AbstractHandler implements HandlerInterface
{
    protected FormatterInterface $formatter;
    protected string $minLevel;

    public function __construct(
        string $minLevel = LogLevel::DEBUG,
        ?FormatterInterface $formatter = null
    ) {
        $this->minLevel  = $minLevel;
        $this->formatter = $formatter ?? new LineFormatter();
    }

    public function handle(string $level, string $message, array $context, string $channel): void
    {
        if (!LogLevel::isAtLeast($level, $this->minLevel)) return;

        $formatted = $this->formatter->format($level, $message, $context, $channel);

        $this->write($formatted, $level, $channel);
    }

    abstract protected function write(string $formatted, string $level, string $channel): void;

    public function getMinLevel(): string { return $this->minLevel; }

    protected function ensureDir(string $path): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
    }
}