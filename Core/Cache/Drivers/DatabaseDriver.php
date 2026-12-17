<?php

declare(strict_types=1);

namespace Core\Cache\Drivers;

use Core\Cache\CacheInterface;
use Core\Database\Database;

class DatabaseDriver implements CacheInterface
{
    private array $activeTags = [];

    public function __construct(
        private Database $db,
        private string $table = 'cache',
        private string $prefix = ''
    ) {}

    public function get(string $key, mixed $default = null): mixed
    {
        $row = $this->db->table($this->table)
            ->where('key', $this->key($key))
            ->first();

        if (!$row) return $default;

        if ((int) $row['expires_at'] !== 0 && (int) $row['expires_at'] < time()) {
            $this->forget($key);
            return $default;
        }

        return @unserialize((string) $row['value']);
    }

    public function set(string $key, mixed $value, ?int $ttl = null, array $tags = []): bool
    {
        $expires = $ttl === null ? 0 : time() + $ttl;
        $allTags = array_values(array_unique(array_merge($this->activeTags, $tags)));
        $tagsStr = implode(',', $allTags);

        $this->db->statement(
            "INSERT INTO {$this->table} (`key`, `value`, `expires_at`, `tags`)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            `value`      = VALUES(`value`),
            `expires_at` = VALUES(`expires_at`),
            `tags`       = VALUES(`tags`)",
            [$this->key($key), serialize($value), $expires, $tagsStr]
        );

        return true;
    }

    public function has(string $key): bool
    {
        return $this->get($key, '__miss__') !== '__miss__';
    }

    public function forget(string $key): bool
    {
        $this->db->table($this->table)->where('key', $this->key($key))->delete();
        return true;
    }

    public function flush(): bool
    {
        $this->db->table($this->table)->whereRaw('1=1')->delete();
        return true;
    }

    public function ttl(string $key): int
    {
        $row = $this->db->table($this->table)
            ->select(['expires_at'])
            ->where('key', $this->key($key))
            ->first();

        if (!$row) return -1;

        $expires = (int) $row['expires_at'];
        if ($expires === 0) return -1;

        $remain = $expires - time();
        return $remain > 0 ? $remain : -1;
    }

    public function tags(string|array $names): static
    {
        $clone = clone $this;
        $clone->activeTags = is_array($names) ? $names : [$names];
        return $clone;
    }

    public function flushTag(string $tag): bool
    {
        $this->db->statement(
            "DELETE FROM {$this->table} WHERE FIND_IN_SET(?, tags)",
            [$tag]
        );
        return true;
    }

    public function remember(string $key, callable $callback, ?int $ttl = null): mixed
    {
        $value = $this->get($key, '__miss__');
        if ($value !== '__miss__') return $value;

        $value = $callback();
        $this->set($key, $value, $ttl);
        return $value;
    }

    public function rememberForever(string $key, callable $callback): mixed
    {
        return $this->remember($key, $callback, null);
    }

    public function increment(string $key, int $amount = 1): int
    {
        $value = (int) $this->get($key, 0);
        $value += $amount;
        $this->set($key, $value);
        return $value;
    }

    public function decrement(string $key, int $amount = 1): int
    {
        return $this->increment($key, -$amount);
    }

    public function pull(string $key, mixed $default = null): mixed
    {
        $value = $this->get($key, $default);
        $this->forget($key);
        return $value;
    }

    public function getOrSet(string $key, callable $callback, ?int $ttl = null): mixed
    {
        return $this->remember($key, $callback, $ttl);
    }

    public function many(array $keys): array
    {
        $out = [];
        foreach ($keys as $key) $out[$key] = $this->get($key);
        return $out;
    }

    public function putMany(array $values, ?int $ttl = null): bool
    {
        foreach ($values as $k => $v) {
            if (!$this->set($k, $v, $ttl)) return false;
        }
        return true;
    }

    public function forgetMany(array $keys): bool
    {
        foreach ($keys as $k) $this->forget($k);
        return true;
    }

    public function purgeExpired(): int
    {
        return $this->db->table($this->table)
            ->where('expires_at', '>', 0)
            ->where('expires_at', '<', time())
            ->delete();
    }

    private function key(string $key): string
    {
        return $this->prefix . $key;
    }
}
