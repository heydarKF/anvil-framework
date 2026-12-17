<?php
declare(strict_types=1);

namespace Core\Queue;

use Core\Database\Database;

class FailedJobRepository
{
    public function __construct(
        private Database $db,
        private string $table = 'failed_jobs'
    ) {}

    public function log(array $payload, \Throwable $exception): string
    {
        $id = bin2hex(random_bytes(16));

        $this->db->table($this->table)->insert([
            'id'         => $id,
            'queue'      => $payload['queue'] ?? 'default',
            'payload'    => $payload['job'] ?? '',
            'exception'  => (string) $exception,
            'failed_at'  => date('Y-m-d H:i:s'),
        ]);

        return $id;
    }

    public function all(int $limit = 50): array
    {
        return $this->db->table($this->table)
            ->orderBy('failed_at', 'DESC')
            ->limit($limit)
            ->get();
    }

    public function find(string $id): ?array
    {
        return $this->db->table($this->table)->where('id', $id)->first();
    }

    public function forget(string $id): bool
    {
        return $this->db->table($this->table)->where('id', $id)->delete() > 0;
    }

    public function flush(): int
    {
        return $this->db->table($this->table)->whereRaw('1=1')->delete();
    }

    public function count(): int
    {
        return $this->db->table($this->table)->count();
    }
}