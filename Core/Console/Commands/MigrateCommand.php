<?php
declare(strict_types=1);

namespace Core\Console\Commands;

use Core\Console\{Command, Input, Output};
use Core\Database\{Database, Migrator};

class MigrateCommand extends Command
{
    protected string $name        = 'migrate';
    protected string $description = 'اجرای migrationها';
    protected string $signature   = 'migrate {action=run} {--step=1} {--force}';

    public function handle(Input $input, Output $output): int
    {
        $action = (string) $input->argument('action', 'run');
        $step   = (int) $input->option('step', 1);

        $db = Database::getInstance();
        $migrator = new Migrator(
            $db,
            $this->app->basePath() . '/database/migrations',
            'migrations'
        );

        return match ($action) {
            'run'      => $this->runMigrations($migrator, $output),
            'rollback' => $this->rollback($migrator, $step, $output),
            'reset'    => $this->reset($migrator, $output),
            'status'   => $this->status($migrator, $output),
            default    => $this->unknownAction($action, $output),
        };
    }

    private function runMigrations(Migrator $migrator, Output $output): int
    {
        $output->info('در حال اجرای migrationها...');
        $output->newline();

        $executed = $migrator->run();

        if (empty($executed)) {
            $output->warn('همه‌ی migrationها قبلاً اجرا شده‌اند.');
            return 0;
        }

        foreach ($executed as $name) {
            $output->success($name);
        }

        $output->newline();
        $output->success('جمع: ' . count($executed) . ' migration اجرا شد.');
        return 0;
    }

    private function rollback(Migrator $migrator, int $step, Output $output): int
    {
        $output->info("در حال rollback {$step} migration...");
        $output->newline();

        $rolled = $migrator->rollback($step);

        if (empty($rolled)) {
            $output->warn('چیزی برای rollback نیست.');
            return 0;
        }

        foreach ($rolled as $name) {
            $output->success($name . ' rollback شد');
        }

        $output->newline();
        $output->success('جمع: ' . count($rolled) . ' migration rollback شد.');
        return 0;
    }

    private function reset(Migrator $migrator, Output $output): int
    {
        $output->warn('در حال rollback همه‌ی migrationها...');
        $output->newline();

        $rolled = $migrator->reset();

        foreach ($rolled as $name) {
            $output->success($name . ' rollback شد');
        }

        $output->newline();
        $output->success('جمع: ' . count($rolled) . ' migration rollback شد.');
        return 0;
    }

    private function status(Migrator $migrator, Output $output): int
    {
        $output->title('Migration Status');
        // فرض: Migrator متد status() نداره — می‌سازیمش یا از run() خالی استفاده می‌کنیم
        $output->muted('این قابلیت در نسخه بعدی اضافه می‌شود.');
        return 0;
    }

    private function unknownAction(string $action, Output $output): int
    {
        $output->error("action [{$action}] معتبر نیست.");
        $output->muted('مقادیر مجاز: run, rollback, reset, status');
        return 1;
    }
}