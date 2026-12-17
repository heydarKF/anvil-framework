<?php
declare(strict_types=1);

namespace Core\Queue\Drivers;

use Core\Queue\Job;
use Core\Queue\QueueInterface;

class ArrayDriver implements QueueInterface
{
    /** @var array<string, array<string, array>> */
    private array $queues = [];

    /** @var array<string, array> */
    private array $reserved = [];

    public function push(Job $job, string $queue = 'default', int $delay = 0): string
    {
        $id = bin2hex(random_bytes(16));

        $this->queues[$queue][$id] = [
            'id'           => $id,
            'job'          => $job->toPayload(),
            'queue'        => $queue,
            'attempts'     => 0,
            'max_attempts' => $job->tries,
            'backoff'      => $job->backoff,
            'timeout'      => $job->timeout,
            'available_at' => time() + $delay,
            'created_at'   => time(),
            'reserved_at'  => null,
        ];

        return $id;
    }

    public function pop(string $queue = 'default'): ?array
    {
        if (empty($this->queues[$queue])) return null;

        $now = time();

        foreach ($this->queues[$queue] as $id => $payload) {
            if ($payload['available_at'] > $now) continue;

            // ─── انتقال به reserved ───
            unset($this->queues[$queue][$id]);

            $payload['reserved_at'] = $now;
            $payload['attempts']++;

            $this->reserved[$id] = $payload;

            return $payload;
        }

        return null;
    }

    public function delete(string $id): bool
    {
        unset($this->reserved[$id]);
        return true;
    }

    public function release(string $id, array $payload, int $delay = 0): bool
    {
        unset($this->reserved[$id]);

        $payload['available_at'] = time() + $delay;
        $payload['reserved_at']  = null;

        $this->queues[$payload['queue']][$id] = $payload;

        return true;
    }

    public function size(string $queue = 'default'): int
    {
        return count($this->queues[$queue] ?? []);
    }

    public function clear(string $queue = 'default'): bool
    {
        $this->queues[$queue] = [];
        return true;
    }

    public function peek(string $queue = 'default', int $limit = 10): array
    {
        return array_slice(array_values($this->queues[$queue] ?? []), 0, $limit);
    }
}