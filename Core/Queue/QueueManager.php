<?php
declare(strict_types=1);

namespace Core\Queue;

use Core\Database\Database;
use Core\Queue\Drivers\ArrayDriver;
use Core\Queue\Drivers\DatabaseDriver;
use Core\Queue\Drivers\FileDriver;
use RuntimeException;

class QueueManager
{
    /** @var array<string, QueueInterface> */
    private array $stores = [];
    private string $default;

    public function __construct(
        private array $config,
        private Database $db
    ) {
        $this->default = $config['default'] ?? 'file';
    }

    public function driver(?string $name = null): QueueInterface
    {
        $name ??= $this->default;

        if (isset($this->stores[$name])) {
            return $this->stores[$name];
        }

        $driverConfig = $this->config['stores'][$name] ?? null;
        if (!$driverConfig) {
            throw new RuntimeException("Queue driver [{$name}] not configured.");
        }

        return $this->stores[$name] = $this->createDriver($driverConfig);
    }

    public function push(Job $job, ?string $queue = null, int $delay = 0): string
    {
        $queue ??= $job->queue ?? 'default';
        return $this->driver()->push($job, $queue, $delay);
    }

    public function later(int $delay, Job $job, ?string $queue = null): string
    {
        return $this->push($job, $queue, $delay);
    }

    public function size(string $queue = 'default'): int
    {
        return $this->driver()->size($queue);
    }

    public function clear(string $queue = 'default'): bool
    {
        return $this->driver()->clear($queue);
    }

    public function failed(): FailedJobRepository
    {
        return new FailedJobRepository(
            $this->db,
            $this->config['failed_table'] ?? 'failed_jobs'
        );
    }

    public function worker(array $queues = ['high', 'default', 'low']): Worker
    {
        return new Worker($this, $this->failed(), $queues);
    }

    protected function createDriver(array $config): QueueInterface
    {
        $driver = $config['driver'] ?? 'file';

        return match ($driver) {
            'file' => new FileDriver(
                $config['path'] ?? (dirname(__DIR__, 2) . '/Storage/queue'),
                $config['prefix'] ?? 'queue_'
            ),
            'database' => new DatabaseDriver(
                $this->db,
                $config['table'] ?? 'jobs'
            ),
            'array' => new ArrayDriver(),
            default => throw new RuntimeException("Queue driver [{$driver}] not supported."),
        };
    }
}