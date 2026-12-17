<?php
declare(strict_types=1);

namespace Core\Console\Commands;

use Core\Console\{Command, Input, Output};

class CronCommand extends Command
{
    protected string $name        = 'cron';
    protected string $description = 'اجرای پاک‌سازی‌های دوره‌ای';
    protected string $signature   = 'cron {--task=all}';

    public function handle(Input $input, Output $output): int
    {
        $task = (string) $input->option('task', 'all');

        $output->title('Cron — پاک‌سازی دوره‌ای');

        $tasks = [
            'rate_limits'   => 'پاک‌سازی RateLimiterهای منقضی',
            'remember'      => 'پاک‌سازی RememberMe tokenهای منقضی',
            'cache'         => 'پاک‌سازی Cacheهای منقضی',
            'logs'          => 'پاک‌سازی لاگ‌های قدیمی',
            'failed_jobs'   => 'پاک‌سازی Failed Jobs قدیمی',
        ];

        $run = $task === 'all' ? array_keys($tasks) : [$task];

        foreach ($run as $key) {
            if (!isset($tasks[$key])) {
                $output->warn("task [{$key}] ناشناخته — skip");
                continue;
            }

            $output->info($tasks[$key] . '...');
            try {
                $count = $this->runTask($key);
                $output->success($tasks[$key] . " ({$count} رکورد)");
            } catch (\Throwable $e) {
                $output->error($tasks[$key] . ' — ' . $e->getMessage());
            }
        }

        $output->newline();
        $output->success('Cron تمام شد.');
        return 0;
    }

    private function runTask(string $key): int
    {
        return match ($key) {
            'rate_limits' => (int) $this->app->make(\Core\Auth\RateLimiter::class)->purgeExpired(),
            'remember'    => (int) $this->app->make(\Core\Auth\RememberMe::class)->purgeExpired(),
            'cache'       => (int) $this->app->cache()->purgeExpired(),
            'logs'        => $this->purgeOldLogs(),
            'failed_jobs' => $this->purgeOldFailedJobs(),
            default       => 0,
        };
    }

    private function purgeOldLogs(): int
    {
        $dir = $this->app->basePath() . '/Storage/logs';
        if (!is_dir($dir)) return 0;

        $cutoff = time() - (30 * 86400);
        $count  = 0;

        foreach (glob($dir . '/*.log') as $file) {
            if (filemtime($file) < $cutoff) {
                @unlink($file);
                $count++;
            }
        }

        return $count;
    }

    private function purgeOldFailedJobs(): int
    {
        $failed = $this->app->queue()->failed();
        $cutoff = date('Y-m-d H:i:s', time() - (30 * 86400));
        $count  = 0;

        foreach ($failed->all(1000) as $row) {
            if (($row['failed_at'] ?? '') < $cutoff) {
                $failed->forget($row['id']);
                $count++;
            }
        }

        return $count;
    }
}