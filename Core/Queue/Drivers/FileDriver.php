<?php
declare(strict_types=1);

namespace Core\Queue\Drivers;

use Core\Queue\Job;
use Core\Queue\QueueInterface;

class FileDriver implements QueueInterface
{
    public function __construct(
        private string $path,
        private string $prefix = 'queue_'
    ) {
        if (!is_dir($this->path)) {
            @mkdir($this->path, 0777, true);
        }
    }

    public function push(Job $job, string $queue = 'default', int $delay = 0): string
    {
        $id      = bin2hex(random_bytes(16));
        $payload = [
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

        $this->write($queue, $id, $payload);

        return $id;
    }

    public function pop(string $queue = 'default'): ?array
    {
        $dir = $this->queueDir($queue);
        if (!is_dir($dir)) return null;

        $files = glob($dir . '/*.job') ?: [];
        sort($files);

        $now = time();

        foreach ($files as $file) {
            $payload = @unserialize(@file_get_contents($file));
            if (!is_array($payload)) {
                @unlink($file);
                continue;
            }

            if ($payload['available_at'] > $now) continue;

            // ─── Atomic reserve: rename به .reserved ───
            $reserved = $file . '.reserved.' . getmypid();

            if (!@rename($file, $reserved)) {
                continue;   // یه worker دیگه بردش
            }

            $payload['reserved_at'] = $now;
            $payload['attempts']++;

            @file_put_contents($reserved, serialize($payload));

            return $payload;
        }

        return null;
    }

    public function delete(string $id): bool
    {
        $pattern = $this->path . '/*/' . $this->prefix . $id . '.job*';
        $files   = glob($pattern) ?: [];

        foreach ($files as $file) {
            @unlink($file);
        }

        return true;
    }

    public function release(string $id, array $payload, int $delay = 0): bool
    {
        $this->delete($id);

        $payload['available_at'] = time() + $delay;
        $payload['reserved_at']  = null;

        $this->write($payload['queue'], $id, $payload);

        return true;
    }

    public function size(string $queue = 'default'): int
    {
        $dir = $this->queueDir($queue);
        if (!is_dir($dir)) return 0;

        return count(glob($dir . '/*.job') ?: []);
    }

    public function clear(string $queue = 'default'): bool
    {
        $dir = $this->queueDir($queue);
        if (!is_dir($dir)) return true;

        foreach (glob($dir . '/*') ?: [] as $file) {
            @unlink($file);
        }

        return true;
    }

    public function peek(string $queue = 'default', int $limit = 10): array
    {
        $dir = $this->queueDir($queue);
        if (!is_dir($dir)) return [];

        $files = glob($dir . '/*.job') ?: [];
        sort($files);

        $out = [];
        foreach (array_slice($files, 0, $limit) as $file) {
            $payload = @unserialize(@file_get_contents($file));
            if (is_array($payload)) $out[] = $payload;
        }

        return $out;
    }

    /**
     * بازیابی jobهای reserved که workerشان مرده.
     */
    public function recoverStale(int $threshold = 300): int
    {
        $count = 0;
        $now   = time();

        foreach (glob($this->path . '/*/*.reserved.*') ?: [] as $file) {
            if (@filemtime($file) + $threshold > $now) continue;

            $payload = @unserialize(@file_get_contents($file));
            if (!is_array($payload)) {
                @unlink($file);
                continue;
            }

            @unlink($file);

            $payload['available_at'] = time();
            $payload['reserved_at']  = null;

            $this->write($payload['queue'], $payload['id'], $payload);

            $count++;
        }

        return $count;
    }

    private function write(string $queue, string $id, array $payload): void
    {
        $dir = $this->queueDir($queue);
        if (!is_dir($dir)) @mkdir($dir, 0777, true);

        $file = $dir . '/' . $this->prefix . $id . '.job';
        $tmp  = $file . '.tmp';

        @file_put_contents($tmp, serialize($payload));
        @rename($tmp, $file);
    }

    private function queueDir(string $queue): string
    {
        return $this->path . '/' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $queue);
    }
}