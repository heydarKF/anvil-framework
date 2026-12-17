<?php
declare(strict_types=1);

namespace Core\Console\Commands;

use Core\Console\{Command, Input, Output};
use Core\Database\Database;
use App\Database\Seeds\PlatformSeeder;

class SeedCommand extends Command
{
    protected string $name        = 'seed';
    protected string $description = 'اجرای seederها';
    protected string $signature   = 'seed {class=PlatformSeeder}';

    public function handle(Input $input, Output $output): int
    {
        $class = (string) $input->argument('class', 'PlatformSeeder');

        $fullClass = str_contains($class, '\\')
            ? $class
            : 'App\\Database\\Seeds\\' . $class;

        if (!class_exists($fullClass)) {
            $output->error("Seeder [{$fullClass}] پیدا نشد.");
            return 1;
        }

        $output->info("در حال اجرای {$fullClass}...");
        $output->newline();

        try {
            $seeder = new $fullClass(Database::getInstance());
            $seeder->run();
        } catch (\Throwable $e) {
            $output->error('خطا در seeder: ' . $e->getMessage());
            return 1;
        }

        $output->newline();
        $output->success('Seeder با موفقیت اجرا شد.');
        return 0;
    }
}