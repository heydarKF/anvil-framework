<?php
declare(strict_types=1);

namespace Core\Console\Commands;

use Core\Console\{Command, Input, Output};

class ListCommand extends Command
{
    protected string $name        = 'list';
    protected string $description = 'لیست همه commandها';
    protected string $signature   = 'list';

    public function handle(Input $input, Output $output): int
    {
        $output->title('Anvil Console');
        $output->line();
        $output->line('  Usage: php bin/console <command> [arguments] [options]');
        $output->newline();
        $output->line('  Commands:');

        foreach ($this->app->make(\Core\Console\ConsoleApplication::class)->commands() as $cmd) {
            $output->line('    ' . str_pad($cmd->name(), 18) . $cmd->description());
        }

        $output->newline();
        return 0;
    }
}