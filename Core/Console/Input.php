<?php
declare(strict_types=1);

namespace Core\Console;

class Input
{
    public function __construct(
        private string $commandName,
        private array $arguments = [],
        private array $options = [],
        private array $flags = [],
    ) {}

    public function commandName(): string { return $this->commandName; }

    public function argument(string $name, mixed $default = null): mixed
    {
        return $this->arguments[$name] ?? $default;
    }

    public function arguments(): array { return $this->arguments; }

    public function option(string $name, mixed $default = null): mixed
    {
        return $this->options[$name] ?? $default;
    }

    public function options(): array { return $this->options; }

    public function hasFlag(string $name): bool
    {
        return in_array($name, $this->flags, true);
    }

    public function hasArgument(string $name): bool
    {
        return array_key_exists($name, $this->arguments);
    }

    public function hasOption(string $name): bool
    {
        return array_key_exists($name, $this->options);
    }
}