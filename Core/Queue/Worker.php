<?php

declare(strict_types=1);

namespace Core\Queue;

class Worker
{
    private bool $shouldStop = false;

    public function __construct(
        private QueueManager $manager,
        private FailedJobRepository $failed,
        private array $queues = ['high', 'default', 'low']
    ) {}

    /**
     * @param int  $maxJobs  حداکثر job قبل از خروج (0 = بی‌نهایت)
     * @param bool $once     فقط یک job پردازش کن و برگرد
     * @param int  $sleep    ثانیه استراحت وقتی queue خالیه
     */
    public function work(int $maxJobs = 0, bool $once = false, int $sleep = 1): array
    {
        $processed = 0;
        $failed_   = 0;
        $attempts  = 0;   // ← شمارش کل تلاش‌ها

        while (!$this->shouldStop) {
            if ($maxJobs > 0 && $attempts >= $maxJobs) break;
            if ($once && $attempts >= 1) break;

            $payload = $this->popNext();

            if ($payload === null) {
                if ($once) break;
                sleep($sleep);
                continue;
            }

            $attempts++;

            $ok = $this->process($payload);

            if ($ok) $processed++;
            else     $failed_++;
        }

        return ['processed' => $processed, 'failed' => $failed_];
    }


    public function stop(): void
    {
        $this->shouldStop = true;
    }

    /**
     * پردازش یک job مشخص.
     */
    public function process(array $payload): bool
    {
        $queue = $this->manager->driver();

        try {
            $job = Job::fromPayload($payload['job']);

            // ─── timeout guard ───
            $start = microtime(true);

            $job->handle();

            $elapsed = microtime(true) - $start;
            if ($elapsed > $job->timeout) {
                throw new \RuntimeException("Job exceeded timeout ({$job->timeout}s).");
            }

            $queue->delete($payload['id']);
            return true;
        } catch (\Throwable $e) {
            return $this->handleFailure($payload, $e);
        }
    }

    private function popNext(): ?array
    {
        foreach ($this->queues as $queueName) {
            $payload = $this->manager->driver()->pop($queueName);
            if ($payload !== null) return $payload;
        }
        return null;
    }

    private function handleFailure(array $payload, \Throwable $e): bool
    {
        $attempts    = $payload['attempts'];
        $maxAttempts = $payload['max_attempts'];

        if ($attempts < $maxAttempts) {
            // ─── retry با backoff ───
            $delay = $payload['backoff'] * $attempts;

            $this->manager->driver()->release($payload['id'], $payload, $delay);

            $this->log("Job {$payload['id']} failed (attempt {$attempts}/{$maxAttempts}). Retry in {$delay}s.");
            return false;
        }

        // ─── move to failed ───
        $this->failed->log($payload, $e);
        $this->manager->driver()->delete($payload['id']);

        // ─── call job's failed() ───
        try {
            $job = Job::fromPayload($payload['job']);
            $job->failed($e);
        } catch (\Throwable) {
            // از failed() خودش هم خطا داد — ignore
        }

        $this->log("Job {$payload['id']} permanently failed: {$e->getMessage()}");
        return false;
    }

    private function log(string $msg): void
    {
        // می‌تواند به Logger وصل شود
        error_log('[Queue] ' . $msg);
    }
}
