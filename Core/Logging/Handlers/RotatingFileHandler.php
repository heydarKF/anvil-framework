<?php
declare(strict_types=1);

namespace Core\Logging\Handlers;

class RotatingFileHandler extends AbstractHandler
{
    public function __construct(
        private string $path,
        private int $maxSize = 10485760,   // 10 MB
        private int $maxFiles = 5,
        string $minLevel = \Core\Logging\LogLevel::DEBUG,
        ?\Core\Logging\Formatters\FormatterInterface $formatter = null
    ) {
        parent::__construct($minLevel, $formatter);
        $this->ensureDir($path);
    }

    protected function write(string $formatted, string $level, string $channel): void
    {
        if (is_file($this->path) && filesize($this->path) + strlen($formatted) > $this->maxSize) {
            $this->rotate();
        }

        @file_put_contents($this->path, $formatted . PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    private function rotate(): void
    {
        for ($i = $this->maxFiles - 1; $i >= 1; $i--) {
            $old = "{$this->path}.{$i}";
            $new = "{$this->path}." . ($i + 1);
            if (is_file($old)) @rename($old, $new);
        }
        @rename($this->path, "{$this->path}.1");
    }
}