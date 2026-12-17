<?php

declare(strict_types=1);

namespace Core\Auth;

use Core\Database\Database;

class RateLimiter
{
    public function __construct(
        private Database $db,
        private string $table = 'rate_limits'
    ) {}

    public function tooManyAttempts(string $key, int $maxAttempts, int $decaySeconds = 900): bool
    {
        return $this->attempts($key, $decaySeconds) >= $maxAttempts;
    }

    public function attempts(string $key, int $decaySeconds = 900): int
    {
        $row = $this->db->table($this->table)
            ->where('key_hash', $this->hash($key))
            ->where('expires_at', '>', $this->now())
            ->first();

        return (int) ($row['attempts'] ?? 0);
    }

    public function hit(string $key, int $decaySeconds = 900): void
    {
        $hash    = $this->hash($key);
        $now     = date('Y-m-d H:i:s');
        $expires = date('Y-m-d H:i:s', time() + $decaySeconds);

        // Atomic upsert — race condition safe
        // - اگه expired باشه: از ۱ شروع می‌کنه
        // - اگه active باشه: attempts++ و expires رو extend می‌کنه (rolling)
        $sql = "INSERT INTO {$this->table} (key_hash, attempts, expires_at, created_at)
            VALUES (?, 1, ?, ?)
            ON DUPLICATE KEY UPDATE
                attempts   = IF(expires_at > VALUES(created_at), attempts + 1, 1),
                expires_at = VALUES(expires_at),
                created_at = VALUES(created_at)";

        $this->db->statement($sql, [$hash, $expires, $now]);
    }

    public function clear(string $key): void
    {
        $this->db->table($this->table)->where('key_hash', $this->hash($key))->delete();
    }

    public function availableIn(string $key): int
    {
        $row = $this->db->table($this->table)->where('key_hash', $this->hash($key))->first();
        if (!$row) return 0;
        return max(0, strtotime((string) $row['expires_at']) - time());
    }

    public function purgeExpired(): int
    {
        return $this->db->table($this->table)->where('expires_at', '<', $this->now())->delete();
    }

    private function hash(string $key): string
    {
        return hash('sha256', $key);
    }

    private function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}
