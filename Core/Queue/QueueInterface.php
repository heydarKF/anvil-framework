<?php
declare(strict_types=1);

namespace Core\Queue;

interface QueueInterface
{
    /**
     * Push job به queue. اگه delay>0، job تا اون زمان قابل پردازش نیست.
     */
    public function push(Job $job, string $queue = 'default', int $delay = 0): string;

    /**
     * Pop یک job از queue (atomic). null اگه خالی باشه.
     */
    public function pop(string $queue = 'default'): ?array;

    /**
     * حذف job بعد از موفقیت.
     */
    public function delete(string $id): bool;

    /**
     * برگرداندن job به queue برای retry بعدی.
     */
    public function release(string $id, array $payload, int $delay = 0): bool;

    /**
     * تعداد jobهای در انتظار.
     */
    public function size(string $queue = 'default'): int;

    /**
     * پاک‌سازی همه‌ی jobهای queue.
     */
    public function clear(string $queue = 'default'): bool;

    /**
     * لیست jobهای در انتظار (بدون pop).
     */
    public function peek(string $queue = 'default', int $limit = 10): array;
}