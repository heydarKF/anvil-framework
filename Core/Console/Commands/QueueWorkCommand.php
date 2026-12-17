<?php
declare(strict_types=1);

namespace Core\Console\Commands;

use Core\Console\{Command, Input, Output};

class QueueWorkCommand extends Command
{
    protected string $name        = 'queue:work';
    protected string $description = 'اجرای Worker صف';
    protected string $signature   = 'queue:work {--max-jobs=0} {--once} {--sleep=1} {--queues=high,default,low}';

    public function handle(Input $input, Output $output): int
    {
        $maxJobs = (int)   $input->option('max-jobs', 0);
        $once    = (bool)  $input->hasFlag('once');
        $sleep   = (int)   $input->option('sleep', 1);
        $queues  = array_map('trim', explode(',', (string) $input->option('queues', 'high,default,low')));

        $output->title('Queue Worker');
        $output->muted('Queues:  ' . implode(', ', $queues));
        $output->muted('Max Jobs: ' . ($maxJobs === 0 ? 'بی‌نهایت' : $maxJobs));
        $output->muted('Sleep:   ' . $sleep . 's');
        $output->newline();

        $worker = $this->app->queue()->worker($queues);

        // Graceful shutdown در CLI
        if (function_exists('pcntl_signal')) {
            pcntl_async_signals(true);
            pcntl_signal(SIGTERM, fn() => $worker->stop());
            pcntl_signal(SIGINT,  fn() => $worker->stop());
        }

        $result = $worker->work(
            maxJobs: $maxJobs,
            once:    $once,
            sleep:   $sleep,
        );

        $output->newline();
        $output->success('Processed: ' . $result['processed']);
        if (($result['failed'] ?? 0) > 0) {
            $output->warn('Failed:    ' . $result['failed']);
        }

        return 0;
    }
}