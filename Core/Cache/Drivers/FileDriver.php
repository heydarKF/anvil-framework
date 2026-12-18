<?php

declare(strict_types=1);

namespace Core\Cache\Drivers;

use Core\Cache\CacheInterface;

class FileDriver implements CacheInterface
{
    private array $activeTags = [];

    public function __construct(
        private string $path,
        private string $prefix = 'cache_'
    ) {
        if (!is_dir($this->path)) {
            @mkdir($this->path, 0777, true);
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $file = $this->path($key);

        if (!is_file($file)) return $default;

        $raw = @file_get_contents($file);
        if ($raw === false || $raw === '') {
            @unlink($file);
            return $default;
        }

        $data = @unserialize($raw);
        if (!is_array($data) || !isset($data['expires'], $data['value'])) {
            @unlink($file);
            return $default;
        }

        if ($data['expires'] !== 0 && $data['expires'] < time()) {
            @unlink($file);
            return $default;
        }

        return $data['value'];
    }

    public function set(string $key, mixed $value, ?int $ttl = null, array $tags = []): bool
    {
        $file = $this->path($key);
        $dir  = dirname($file);

        if (!is_dir($dir)) @mkdir($dir, 0777, true);

        $data = [
            'expires' => $ttl === null ? 0 : time() + $ttl,
            'value'   => $value,
        ];

        $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';

        if (@file_put_contents($tmp, serialize($data)) === false) {
            return false;
        }

        if (!@rename($tmp, $file)) {
            @unlink($tmp);
            return false;
        }

        $allTags = array_values(array_unique(array_merge($this->activeTags, $tags)));

        foreach ($allTags as $tag) {
            $this->addToTagIndex($tag, $key);
        }

        return true;
    }

    public function has(string $key): bool
    {
        return $this->get($key, '__miss__') !== '__miss__';
    }

    public function forget(string $key): bool
    {
        $file = $this->path($key);
        return !is_file($file) || @unlink($file);
    }

    public function flush(): bool
    {
        if (!is_dir($this->path)) return true;

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->path, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $file) {
            if ($file->isDir()) {
                @rmdir($file->getPathname());
            } else {
                @unlink($file->getPathname());
            }
        }

        return true;
    }

    public function ttl(string $key): int
    {
        $file = $this->path($key);
        if (!is_file($file)) return -1;

        $raw = @file_get_contents($file);
        if ($raw === false) return -1;

        $data = @unserialize($raw);
        if (!is_array($data)) return -1;

        if ($data['expires'] === 0) return -1;   // forever

        $remain = $data['expires'] - time();
        return $remain > 0 ? $remain : -1;
    }

    // ─── Tags ───
    public function tags(string|array $names): static
    {
        $clone = clone $this;
        $clone->activeTags = is_array($names) ? $names : [$names];
        return $clone;
    }

    private function addToTagIndex(string $tag, string $key): void
    {
        $indexFile = $this->path . '/_tag_' . md5($tag) . '.idx';

        // Acquire an exclusive lock on the index file so concurrent
        // read-modify-write cycles cannot lose updates.
        $lockFile = $indexFile . '.lock';
        $fp = @fopen($lockFile, 'c+');
        if ($fp === false) {
            // Fall back to unlocked operation if locking is unavailable.
            $this->writeTagIndex($indexFile, $key);
            return;
        }
        try {
            if (!flock($fp, LOCK_EX)) {
                $this->writeTagIndex($indexFile, $key);
                return;
            }

            $keys = [];
            if (is_file($indexFile)) {
                $raw = @file_get_contents($indexFile);
                $keys = $raw ? (@unserialize($raw) ?: []) : [];
            }

            if (!in_array($key, $keys, true)) {
                $keys[] = $key;
                $this->writeTagIndexAtomic($indexFile, $keys);
            }
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
            @unlink($lockFile);
        }
    }

    private function writeTagIndex(string $indexFile, string $key): void
    {
        $keys = [];
        if (is_file($indexFile)) {
            $raw = @file_get_contents($indexFile);
            $keys = $raw ? (@unserialize($raw) ?: []) : [];
        }
        if (!in_array($key, $keys, true)) {
            $keys[] = $key;
            @file_put_contents($indexFile, serialize($keys));
        }
    }

    private function writeTagIndexAtomic(string $indexFile, array $keys): void
    {
        $tmp = $indexFile . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, serialize($keys)) === false) {
            @unlink($tmp);
            return;
        }
        @rename($tmp, $indexFile);
    }

    public function flushTag(string $tag): bool
    {
        $indexFile = $this->path . '/_tag_' . md5($tag) . '.idx';
        if (!is_file($indexFile)) return true;

        $raw = @file_get_contents($indexFile);
        $keys = $raw ? (@unserialize($raw) ?: []) : [];

        foreach ($keys as $k) {
            $this->forget($k);
        }

        @unlink($indexFile);
        return true;
    }

    // ─── Helpers ───
    public function remember(string $key, callable $callback, ?int $ttl = null): mixed
    {
        $value = $this->get($key, '__miss__');
        if ($value !== '__miss__') return $value;

        // Serialize computation per key to avoid cache stampede
        // (multiple processes recomputing the same missing key).
        $lockFile = $this->path . '/_lock_' . md5($key) . '.lock';
        $fp = @fopen($lockFile, 'c+');
        if ($fp !== false) {
            try {
                if (flock($fp, LOCK_EX)) {
                    // Re-check after acquiring the lock — another process
                    // may have populated the key while we waited.
                    $value = $this->get($key, '__miss__');
                    if ($value !== '__miss__') {
                        return $value;
                    }
                    $value = $callback();
                    $this->set($key, $value, $ttl);
                    return $value;
                }
            } finally {
                flock($fp, LOCK_UN);
                fclose($fp);
                @unlink($lockFile);
            }
        }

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

    // ─── Path ───
    private function path(string $key): string
    {
        $safe = $this->prefix . preg_replace('/[^A-Za-z0-9_.\-]/', '_', $key);
        // دو سطح پوشه برای تعداد زیاد فایل
        $hash = md5($safe);
        return $this->path . '/' . substr($hash, 0, 2) . '/' . substr($hash, 2, 2) . '/' . $safe;
    }
}
