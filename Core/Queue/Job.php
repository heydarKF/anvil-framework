<?php
declare(strict_types=1);

namespace Core\Queue;

abstract class Job
{
    public int $tries = 3;
    public int $timeout = 60;
    public int $backoff = 5;         // ثانیه پایه
    public ?string $queue = null;     // queue پیش‌فرض (null = default)

    /**
     * منطق اصلی job. اگه exception بندازه، retry می‌شود.
     */
    abstract public function handle(): void;

    /**
     * وقتی job بعد از همه‌ی retryها fail شد.
     */
    public function failed(\Throwable $e): void
    {
        // پیش‌فرض: کاری نمی‌کند. Override کن.
    }

    /**
     * delay مخصوص این job (ثانیه). null = از backoff پیش‌فرض استفاده کن.
     */
    public function retryDelay(int $attempt): int
    {
        // linear backoff: 5s, 10s, 15s, ...
        return $this->backoff * $attempt;
    }

    public function toPayload(): string
    {
        return serialize($this);
    }

    public static function fromPayload(string $payload): static
    {
        $job = @unserialize($payload);
        if (!$job instanceof static) {
            throw new \RuntimeException('Invalid job payload.');
        }
        return $job;
    }
}