<?php
declare(strict_types=1);

namespace Core\Queue\Drivers;

use Core\Database\Database;
use Core\Queue\Job;
use Core\Queue\QueueInterface;

class DatabaseDriver implements QueueInterface
{
    public function __construct(
        private Database $db,
        private string $table = 'jobs'
    ) {}

    public function push(Job $job, string $queue = 'default', int $delay = 0): string
    {
        $id = bin2hex(random_bytes(16));

        $this->db->table($this->table)->insert([
            'id'             => $id,
            'queue'          => $queue,
            'payload'        => $job->toPayload(),
            'attempts'       => 0,
            'max_attempts'   => $job->tries,
            'backoff'        => $job->backoff,
            'timeout'        => $job->timeout,
            'available_at'   => time() + $delay,
            'created_at'     => time(),
            'reserved_at'    => 0,
        ]);

        return $id;
    }

    public function pop(string $queue = 'default'): ?array
    {
        $now = time();

        // ─── Atomic reserve با UPDATE ... LIMIT ───
        $this->db->statement(
            "UPDATE {$this->table}
             SET reserved_at = ?, attempts = attempts + 1
             WHERE queue = ?
               AND reserved_at = 0
               AND available_at <= ?
             ORDER BY available_at ASC, created_at ASC
             LIMIT 1",
            [$now, $queue, $now]
        );

        $row = $this->db->table($this->table)
            ->where('queue', $queue)
            ->where('reserved_at', $now)
            ->first();

        if (!$row) return null;

        return [
            'id'           => $row['id'],
            'job'          => $row['payload'],
            'queue'        => $row['queue'],
            'attempts'     => (int) $row['attempts'],
            'max_attempts' => (int) $row['max_attempts'],
            'backoff'      => (int) $row['backoff'],
            'timeout'      => (int) $row['timeout'],
            'available_at' => (int) $row['available_at'],
            'created_at'   => (int) $row['created_at'],
            'reserved_at'  => (int) $row['reserved_at'],
        ];
    }

    public function delete(string $id): bool
    {
        return $this->db->table($this->table)->where('id', $id)->delete() > 0;
    }

    public function release(string $id, array $payload, int $delay = 0): bool
    {
        return $this->db->table($this->table)->where('id', $id)->update([
            'reserved_at'  => 0,
            'available_at' => time() + $delay,
        ]) >= 0;
    }

    public function size(string $queue = 'default'): int
    {
        return $this->db->table($this->table)->where('queue', $queue)->count();
    }

    public function clear(string $queue = 'default'): bool
    {
        $this->db->table($this->table)->where('queue', $queue)->delete();
        return true;
    }

    public function peek(string $queue = 'default', int $limit = 10): array
    {
        return $this->db->table($this->table)
            ->where('queue', $queue)
            ->orderBy('available_at', 'ASC')
            ->limit($limit)
            ->get();
    }

    public function recoverStale(int $threshold = 300): int
    {
        $cutoff = time() - $threshold;

        return $this->db->table($this->table)
            ->where('reserved_at', '>', 0)
            ->where('reserved_at', '<', $cutoff)
            ->update(['reserved_at' => 0, 'available_at' => time()]);
    }
}