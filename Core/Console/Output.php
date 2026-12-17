<?php
declare(strict_types=1);

namespace Core\Console;

class Output
{
    // رنگ‌های ANSI
    private const RESET  = "\033[0m";
    private const RED    = "\033[31m";
    private const GREEN  = "\033[32m";
    private const YELLOW = "\033[33m";
    private const BLUE   = "\033[34m";
    private const GRAY   = "\033[90m";
    private const BOLD   = "\033[1m";

    public function __construct(
        private bool $colored = true
    ) {}

    public function line(string $message = ''): void
    {
        echo $message . PHP_EOL;
    }

    public function info(string $message): void
    {
        $this->line($this->color($message, self::BLUE));
    }

    public function success(string $message): void
    {
        $this->line($this->color('✓ ' . $message, self::GREEN));
    }

    public function error(string $message): void
    {
        $this->line($this->color('✗ ' . $message, self::RED));
    }

    public function warn(string $message): void
    {
        $this->line($this->color('⚠ ' . $message, self::YELLOW));
    }

    public function muted(string $message): void
    {
        $this->line($this->color($message, self::GRAY));
    }

    public function title(string $message): void
    {
        $this->line();
        $this->line($this->color($message, self::BOLD));
        $this->line($this->color(str_repeat('─', mb_strlen($message)), self::GRAY));
    }

    public function newline(): void
    {
        $this->line();
    }

    private function color(string $text, string $color): string
    {
        if (!$this->colored) return $text;
        return $color . $text . self::RESET;
    }
}