<?php

declare(strict_types=1);

namespace Core\Cache\Drivers;

use Core\Cache\CacheInterface;

class ArrayDriver implements CacheInterface
{
    /** @var array<string, array{value:mixed, expires:int, tags:array}> */
    private array $storage = [];
    private array $activeTags = [];

    public function get(string $key, mixed $default = null): mixed
    {
        if (!isset($this->storage[$key])) return $default;

        $item = $this->storage[$key];
        if ($item['expires'] !== 0 && $item['expires'] < time()) {
            unset($this->storage[$key]);
            return $default;
        }

        return $item['value'];
    }

    public function set(string $key, mixed $value, ?int $ttl = null, array $tags = []): bool
    {
        $allTags = array_values(array_unique(array_merge($this->activeTags, $tags)));

        $this->storage[$key] = [
            'value'   => $value,
            'expires' => $ttl === null ? 0 : time() + $ttl,
            'tags'    => $allTags,
        ];

        return true;
    }
    public function has(string $key): bool
    {
        return $this->get($key, '__miss__') !== '__miss__';
    }

    public function forget(string $key): bool
    {
        unset($this->storage[$key]);
        return true;
    }

    public function flush(): bool
    {
        $this->storage = [];
        return true;
    }

    public function ttl(string $key): int
    {
        if (!isset($this->storage[$key])) return -1;
        $expires = $this->storage[$key]['expires'];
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
        foreach ($this->storage as $k => $item) {
            if (in_array($tag, $item['tags'], true)) {
                unset($this->storage[$k]);
            }
        }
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
        foreach ($values as $k => $v) $this->set($k, $v, $ttl);
        return true;
    }

    public function forgetMany(array $keys): bool
    {
        foreach ($keys as $k) $this->forget($k);
        return true;
    }

    // ─── تست ───
    public function all(): array
    {
        return $this->storage;
    }

    public function count(): int
    {
        return count($this->storage);
    }
}
