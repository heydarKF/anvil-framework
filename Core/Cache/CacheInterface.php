<?php
declare(strict_types=1);

namespace Core\Cache;

interface CacheInterface
{
    public function get(string $key, mixed $default = null): mixed;

    public function set(string $key, mixed $value, ?int $ttl = null, array $tags = []): bool;

    public function has(string $key): bool;

    public function forget(string $key): bool;

    public function flush(): bool;

    public function flushTag(string $tag): bool;

    public function ttl(string $key): int;

    public function tags(string|array $names): static;

    public function remember(string $key, callable $callback, ?int $ttl = null): mixed;

    public function rememberForever(string $key, callable $callback): mixed;

    public function increment(string $key, int $amount = 1): int;

    public function decrement(string $key, int $amount = 1): int;

    public function pull(string $key, mixed $default = null): mixed;

    public function getOrSet(string $key, callable $callback, ?int $ttl = null): mixed;

    public function many(array $keys): array;

    public function putMany(array $values, ?int $ttl = null): bool;

    public function forgetMany(array $keys): bool;
}