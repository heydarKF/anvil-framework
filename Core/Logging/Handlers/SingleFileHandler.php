<?php
declare(strict_types=1);

namespace Core\Logging\Handlers;

class SingleFileHandler extends AbstractHandler
{
    public function __construct(
        private string $path,
        string $minLevel = \Core\Logging\LogLevel::DEBUG,
        ?\Core\Logging\Formatters\FormatterInterface $formatter = null
    ) {
        parent::__construct($minLevel, $formatter);
        $this->ensureDir($path);
    }

    protected function write(string $formatted, string $level, string $channel): void
    {
        @file_put_contents($this->path, $formatted . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}