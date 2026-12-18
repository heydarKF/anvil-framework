<?php
declare(strict_types=1);

namespace Core\Cache;

use Core\Cache\Drivers\ArrayDriver;
use Core\Cache\Drivers\DatabaseDriver;
use Core\Cache\Drivers\FileDriver;
use Core\Database\Database;
use RuntimeException;

class CacheManager
{
    /** @var array<string, CacheInterface> */
    private array $stores = [];
    private string $default;
    private array $config;

    public function __construct(array $config)
    {
        $this->config  = $config;
        $this->default = $config['default'] ?? 'file';
    }

    public function store(?string $name = null): CacheInterface
    {
        $name ??= $this->default;

        if (isset($this->stores[$name])) {
            return $this->stores[$name];
        }

        $driverConfig = $this->config['stores'][$name] ?? null;
        if (!$driverConfig) {
            throw new RuntimeException("Cache store [{$name}] not configured.");
        }

        return $this->stores[$name] = $this->createDriver($driverConfig);
    }

    public function driver(?string $name = null): CacheInterface
    {
        return $this->store($name);
    }

    protected function createDriver(array $config): CacheInterface
    {
        $driver = $config['driver'] ?? 'file';
        $prefix = $config['prefix'] ?? '';

        return match ($driver) {
            'file' => new FileDriver(
                $config['path'] ?? (dirname(__DIR__, 2) . '/Storage/cache/data'),
                $prefix
            ),
            'database' => new DatabaseDriver(
                Database::getInstance(),
                $config['table'] ?? 'cache',
                $prefix
            ),
            'array' => new ArrayDriver(),
            default => throw new RuntimeException("Cache driver [{$driver}] not supported."),
        };
    }

    // ─── Shortcuts (روی default store) ───
    public function get(string $key, mixed $default = null): mixed
    {
        return $this->store()->get($key, $default);
    }

    public function set(string $key, mixed $value, ?int $ttl = null): bool
    {
        return $this->store()->set($key, $value, $ttl);
    }

    public function has(string $key): bool
    {
        return $this->store()->has($key);
    }

    public function forget(string $key): bool
    {
        return $this->store()->forget($key);
    }

    public function flush(): bool
    {
        return $this->store()->flush();
    }

    public function remember(string $key, callable $callback, ?int $ttl = null): mixed
    {
        return $this->store()->remember($key, $callback, $ttl);
    }

    public function rememberForever(string $key, callable $callback): mixed
    {
        return $this->store()->rememberForever($key, $callback);
    }

    public function tags(string|array $names): \Core\Cache\TaggedCache
    {
        return new \Core\Cache\TaggedCache(
            $this->store(),
            is_array($names) ? $names : [$names]
        );
    }

    // ─── Warming ───
    /**
     * @param array<string, callable> $warmers  [key => callback]
     */
    public function warm(array $warmers, ?int $ttl = null): array
    {
        $warmed = [];

        foreach ($warmers as $key => $callback) {
            $this->set($key, $callback(), $ttl);
            $warmed[] = $key;
        }

        return $warmed;
    }

    /**
     * اگه کلید موجوده رد شو (برای bootstrap).
     *
     * Uses a per-key lock file to avoid the check-then-act race where
     * multiple processes all miss and recompute the same warmer.
     */
    public function ensure(array $warmers, ?int $ttl = null): array
    {
        $warmed = [];

        foreach ($warmers as $key => $callback) {
            if (!$this->has($key)) {
                $this->setWithLock($key, $callback, $ttl);
                $warmed[] = $key;
            }
        }

        return $warmed;
    }

    /**
     * Set a key with a per-key file lock to prevent duplicate recomputation
     * when multiple processes race on the same missing key.
     */
    protected function setWithLock(string $key, callable $callback, ?int $ttl = null): void
    {
        $lockDir = $this->config['lock_path'] ?? (dirname($this->config['stores']['file']['path'] ?? '/tmp') . '/locks');
        if (!is_dir($lockDir)) {
            @mkdir($lockDir, 0777, true);
        }
        $lockFile = $lockDir . '/' . md5($key) . '.lock';
        $fp = @fopen($lockFile, 'c+');
        if ($fp !== false) {
            try {
                if (flock($fp, LOCK_EX)) {
                    // Re-check under lock.
                    if (!$this->has($key)) {
                        $this->set($key, $callback(), $ttl);
                    }
                    return;
                }
            } finally {
                flock($fp, LOCK_UN);
                fclose($fp);
                @unlink($lockFile);
            }
        }

        // Fallback: set without lock.
        $this->set($key, $callback(), $ttl);
    }

    public function purgeExpired(): int
    {
        $total = 0;
        foreach (array_keys($this->config['stores'] ?? []) as $name) {
            $store = $this->store($name);
            if (method_exists($store, 'purgeExpired')) {
                $total += $store->purgeExpired();
            }
        }
        return $total;
    }
}