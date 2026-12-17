<?php
declare(strict_types=1);

namespace Core\Console;

use Core\Application;
use Core\Console\Commands\{
    MigrateCommand,
    SeedCommand,
    QueueWorkCommand,
    CronCommand,
    MakeCommand,
    ListCommand,
};

class ConsoleApplication
{
    /** @var Command[] */
    private array $commands = [];

    public function __construct(
        private Application $app,
        private bool $colored = true,
    ) {
        $this->registerCommands();
    }

    private function registerCommands(): void
    {
        $this->commands = [
            new MigrateCommand($this->app),
            new SeedCommand($this->app),
            new QueueWorkCommand($this->app),
            new CronCommand($this->app),
            new MakeCommand($this->app),
            new ListCommand($this->app),
        ];
    }

    /**
     * @return Command[]
     */
    public function commands(): array
    {
        return $this->commands;
    }

    public function output(): Output
    {
        return new Output($this->colored);
    }

    /**
     * @param string[] $argv
     */
    public function run(array $argv): int
    {
        $output = $this->output();

        // argv[0] = script, argv[1] = command
        $commandName = $argv[1] ?? null;

        if ($commandName === null || $commandName === 'list') {
            return $this->runList($output);
        }

        if ($commandName === 'help' || $commandName === '--help' || $commandName === '-h') {
            $this->printHelp($output);
            return 0;
        }

        $command = $this->findCommand($commandName);

        if ($command === null) {
            $output->error("Command [{$commandName}] پیدا نشد.");
            $output->muted("برای دیدن لیست: php bin/console list");
            return 1;
        }

        // پارس ورودی
        [$input, $error] = $this->parseInput($command, array_slice($argv, 2));

        if ($error !== null) {
            $output->error($error);
            return 1;
        }

        try {
            return $command->handle($input, $output);
        } catch (\Throwable $e) {
            $output->error($e->getMessage());
            if ($this->app->config()->get('app.debug', false)) {
                $output->muted($e->getFile() . ':' . $e->getLine());
                foreach (explode("\n", $e->getTraceAsString()) as $line) {
                    $output->muted($line);
                }
            }
            return 1;
        }
    }

    private function findCommand(string $name): ?Command
    {
        foreach ($this->commands as $command) {
            if ($command->name() === $name) return $command;
        }
        return null;
    }

    /**
     * @return array{0: Input, 1: ?string}
     */
    private function parseInput(Command $command, array $tokens): array
    {
        $sig = $command->parseSignature();

        $args      = $sig['arguments'];
        $opts      = $sig['options'];
        $flagsList = $sig['flags'];

        $positional = [];
        $parsedOpts = [];
        $parsedFlags = [];

        foreach ($tokens as $token) {
            // --flag یا --opt=value
            if (str_starts_with($token, '--')) {
                $token = substr($token, 2);

                if (str_contains($token, '=')) {
                    [$key, $value] = explode('=', $token, 2);
                    $parsedOpts[$key] = $value;
                } else {
                    // اگه تو options هست (مثل --step با default خالی)
                    if (array_key_exists($token, $opts)) {
                        $parsedOpts[$token] = '';
                    } else {
                        $parsedFlags[] = $token;
                    }
                }
                continue;
            }

            // -f یا -abc (کوتاه)
            if (str_starts_with($token, '-') && strlen($token) > 1) {
                $chars = str_split(substr($token, 1));
                foreach ($chars as $c) $parsedFlags[] = $c;
                continue;
            }

            // positional argument
            $positional[] = $token;
        }

        // پازل کردن positional argumentها به argهای signature
        $argKeys = array_keys($args);
        foreach ($positional as $i => $value) {
            if (isset($argKeys[$i])) {
                $args[$argKeys[$i]] = $value;
            }
        }

        // merge options
        $parsedOpts = array_merge($opts, $parsedOpts);

        return [
            new Input($command->name(), $args, $parsedOpts, $parsedFlags),
            null,
        ];
    }

    private function runList(Output $output): int
    {
        $output->title('Anvil Console');
        $output->line();

        $maxLen = 0;
        foreach ($this->commands as $cmd) {
            $maxLen = max($maxLen, mb_strlen($cmd->name()));
        }

        foreach ($this->commands as $cmd) {
            $name = str_pad($cmd->name(), $maxLen + 2);
            $output->line('  ' . $name . $cmd->description());
        }

        $output->newline();
        $output->muted('  برای راهنمای هر command: php bin/console <name> --help');
        return 0;
    }

    private function printHelp(Output $output): void
    {
        $output->title('Anvil Console');
        $output->line();
        $output->line('  Usage: php bin/console <command> [arguments] [options]');
        $output->newline();
        $output->line('  Commands:');
        foreach ($this->commands as $cmd) {
            $output->line('    ' . $cmd->name() . '  ' . $cmd->description());
        }
        $output->newline();
    }
}