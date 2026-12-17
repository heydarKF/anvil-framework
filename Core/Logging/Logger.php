<?php
declare(strict_types=1);

namespace Core\Logging;

use Core\Logging\Handlers\HandlerInterface;

class Logger implements LoggerInterface
{
    /** @var HandlerInterface[] */
    private array $handlers = [];

    public function __construct(
        private string $channel = 'app',
        array $handlers = []
    ) {
        $this->handlers = $handlers;
    }

    public function addHandler(HandlerInterface $handler): static
    {
        $this->handlers[] = $handler;
        return $this;
    }

    public function emergency(string|\Stringable $m, array $c = []): void { $this->log(LogLevel::EMERGENCY, $m, $c); }
    public function alert(string|\Stringable $m, array $c = []): void     { $this->log(LogLevel::ALERT,     $m, $c); }
    public function critical(string|\Stringable $m, array $c = []): void  { $this->log(LogLevel::CRITICAL,  $m, $c); }
    public function error(string|\Stringable $m, array $c = []): void     { $this->log(LogLevel::ERROR,     $m, $c); }
    public function warning(string|\Stringable $m, array $c = []): void   { $this->log(LogLevel::WARNING,   $m, $c); }
    public function notice(string|\Stringable $m, array $c = []): void    { $this->log(LogLevel::NOTICE,    $m, $c); }
    public function info(string|\Stringable $m, array $c = []): void      { $this->log(LogLevel::INFO,      $m, $c); }
    public function debug(string|\Stringable $m, array $c = []): void     { $this->log(LogLevel::DEBUG,     $m, $c); }

    public function log(string $level, string|\Stringable $message, array $context = []): void
    {
        $message = (string) $message;

        // افزودن context پیش‌فرض
        $context = array_merge($this->defaultContext(), $context);

        foreach ($this->handlers as $handler) {
            $handler->handle($level, $message, $context, $this->channel);
        }
    }

    public function getChannel(): string { return $this->channel; }

    protected function defaultContext(): array
    {
        $ctx = [];

        if (PHP_SAPI === 'cli') {
            $ctx['env'] = 'cli';
        } else {
            $ctx['ip']     = $_SERVER['REMOTE_ADDR'] ?? null;
            $ctx['method'] = $_SERVER['REQUEST_METHOD'] ?? null;
            $ctx['uri']    = $_SERVER['REQUEST_URI'] ?? null;
        }

        return array_filter($ctx, fn($v) => $v !== null);
    }
}