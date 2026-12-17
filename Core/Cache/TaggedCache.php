<?php
declare(strict_types=1);

namespace Core\Cache;

class TaggedCache implements CacheInterface
{
    public function __construct(
        private CacheInterface $store,
        private array $tags
    ) {}

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->store->get($key, $default);
    }

    public function set(string $key, mixed $value, ?int $ttl = null, array $tags = []): bool
    {
        return $this->store->set($key, $value, $ttl, array_merge($this->tags, $tags));
    }

    public function has(string $key): bool
    {
        return $this->store->has($key);
    }

    public function forget(string $key): bool
    {
        return $this->store->forget($key);
    }

    public function flush(): bool
    {
        foreach ($this->tags as $tag) {
            $this->store->flushTag($tag);
        }
        return true;
    }

    public function flushTag(string $tag): bool
    {
        return $this->store->flushTag($tag);
    }

    public function ttl(string $key): int
    {
        return $this->store->ttl($key);
    }

    public function tags(string|array $names): static
    {
        return new static(
            $this->store,
            array_merge($this->tags, is_array($names) ? $names : [$names])
        );
    }

    public function remember(string $key, callable $callback, ?int $ttl = null): mixed
    {
        $value = $this->store->get($key, '__miss__');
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
        return $this->store->increment($key, $amount);
    }

    public function decrement(string $key, int $amount = 1): int
    {
        return $this->store->decrement($key, $amount);
    }

    public function pull(string $key, mixed $default = null): mixed
    {
        return $this->store->pull($key, $default);
    }

    public function getOrSet(string $key, callable $callback, ?int $ttl = null): mixed
    {
        return $this->remember($key, $callback, $ttl);
    }

    public function many(array $keys): array
    {
        return $this->store->many($keys);
    }

    public function putMany(array $values, ?int $ttl = null): bool
    {
        foreach ($values as $k => $v) {
            $this->set($k, $v, $ttl);
        }
        return true;
    }

    public function forgetMany(array $keys): bool
    {
        return $this->store->forgetMany($keys);
    }
}