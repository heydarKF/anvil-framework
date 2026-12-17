<?php

declare(strict_types=1);

namespace Core\Logging;

use Core\Logging\Handlers\{DailyFileHandler, NullHandler, RotatingFileHandler, SingleFileHandler};
use Core\Logging\Formatters\{JsonFormatter, LineFormatter};
use RuntimeException;

class LogManager
{
    /** @var array<string, Logger> */
    private array $channels = [];

    public function __construct(private array $config) {}

    public function channel(?string $name = null): Logger
    {
        $name ??= $this->config['default'] ?? 'app';

        if (isset($this->channels[$name])) {
            return $this->channels[$name];
        }

        $channelConfig = $this->config['channels'][$name] ?? null;
        if (!$channelConfig) {
            throw new RuntimeException("Log channel [{$name}] not configured.");
        }

        return $this->channels[$name] = $this->build($name, $channelConfig);
    }

    public function stack(array $channels): Logger
    {
        $handlers = [];
        foreach ($channels as $name) {
            $logger = $this->channel($name);
            // کپی handlerها (reflection trick ساده نمی‌خوایم)
            foreach ($this->extractHandlers($logger) as $h) $handlers[] = $h;
        }
        return new Logger('stack', $handlers);
    }

    // Shortcuts روی default
    public function emergency(string|\Stringable $m, array $c = []): void
    {
        $this->channel()->emergency($m, $c);
    }
    public function alert(string|\Stringable $m, array $c = []): void
    {
        $this->channel()->alert($m, $c);
    }
    public function critical(string|\Stringable $m, array $c = []): void
    {
        $this->channel()->critical($m, $c);
    }
    public function error(string|\Stringable $m, array $c = []): void
    {
        $this->channel()->error($m, $c);
    }
    public function warning(string|\Stringable $m, array $c = []): void
    {
        $this->channel()->warning($m, $c);
    }
    public function notice(string|\Stringable $m, array $c = []): void
    {
        $this->channel()->notice($m, $c);
    }
    public function info(string|\Stringable $m, array $c = []): void
    {
        $this->channel()->info($m, $c);
    }
    public function debug(string|\Stringable $m, array $c = []): void
    {
        $this->channel()->debug($m, $c);
    }
    public function log(string $l, string|\Stringable $m, array $c = []): void
    {
        $this->channel()->log($l, $m, $c);
    }

    protected function build(string $name, array $cfg): Logger
    {
        $driver = $cfg['driver'] ?? 'single';
        $level  = $cfg['level']   ?? LogLevel::DEBUG;
        $format = $cfg['format']  ?? 'line';

        $formatter = match ($format) {
            'json' => new JsonFormatter(),
            default => new LineFormatter(),
        };

        $handler = match ($driver) {
            'single'   => new SingleFileHandler($cfg['path'], $level, $formatter),
            'daily'    => new DailyFileHandler(
                directory: $cfg['path'],
                prefix: $cfg['prefix'] ?? $name,
                minLevel: $level,
                retentionDays: $cfg['retention'] ?? 14,
                formatter: $formatter,
            ),
            'rotating' => new RotatingFileHandler(
                path: $cfg['path'] . '/' . ($cfg['prefix'] ?? $name) . '.log',
                maxSize: ($cfg['max_size_mb'] ?? 10) * 1048576,
                maxFiles: $cfg['max_files'] ?? 5,
                minLevel: $level,
                formatter: $formatter,
            ),
            'null'     => new NullHandler(),
            default    => throw new RuntimeException("Log driver [{$driver}] not supported."),
        };

        return new Logger($name, [$handler]);
    }

    /** @return \Core\Logging\Handlers\HandlerInterface[] */
    private function extractHandlers(Logger $logger): array
    {
        $ref = new \ReflectionClass($logger);
        $prop = $ref->getProperty('handlers');
        // setAccessible() تو PHP 8.1+ دیگه لازم نیست
        return $prop->getValue($logger);
    }
}
