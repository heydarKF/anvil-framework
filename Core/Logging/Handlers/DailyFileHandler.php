<?php
declare(strict_types=1);

namespace Core\Logging\Handlers;

class DailyFileHandler extends AbstractHandler
{
    public function __construct(
        private string $directory,
        private string $prefix = 'app',
        string $minLevel = \Core\Logging\LogLevel::DEBUG,
        private int $retentionDays = 14,
        ?\Core\Logging\Formatters\FormatterInterface $formatter = null
    ) {
        parent::__construct($minLevel, $formatter);
        if (!is_dir($directory)) @mkdir($directory, 0777, true);
    }

    protected function write(string $formatted, string $level, string $channel): void
    {
        $date = date('Y-m-d');
        $file = "{$this->directory}/{$this->prefix}-{$date}.log";

        @file_put_contents($file, $formatted . PHP_EOL, FILE_APPEND | LOCK_EX);

        // پاک‌سازی قدیمی — یک‌بار در روز
        if (random_int(1, 100) === 1) {
            $this->cleanup();
        }
    }

    private function cleanup(): void
    {
        $cutoff = time() - ($this->retentionDays * 86400);
        foreach (glob("{$this->directory}/{$this->prefix}-*.log") ?: [] as $file) {
            if (filemtime($file) < $cutoff) @unlink($file);
        }
    }
}