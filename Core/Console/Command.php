<?php
declare(strict_types=1);

namespace Core\Console;

use Core\Application;

abstract class Command
{
    protected string $name        = '';
    protected string $description = '';
    protected string $signature   = '';

    public function __construct(protected Application $app) {}

    public function name(): string        { return $this->name; }
    public function description(): string { return $this->description; }

    /**
     * پارس کردن signature و برگردوندن آرایه‌ی
     * [arguments => [...], options => [...], flags => [...]]
     */
    public function parseSignature(): array
    {
        $args    = [];
        $options = [];
        $flags   = [];

        preg_match_all('/\{([^}]+)\}/', $this->signature, $matches);

        foreach ($matches[1] as $token) {
            $token = trim($token);

            // {--flag}  یا  {--opt=default}  یا  {--opt=}
            if (str_starts_with($token, '--')) {
                $token = substr($token, 2);
                if (str_contains($token, '=')) {
                    [$key, $default] = explode('=', $token, 2);
                    $options[$key] = $default;
                } else {
                    $flags[] = $token;
                }
                continue;
            }

            // {arg}  یا  {arg=default}
            if (str_contains($token, '=')) {
                [$key, $default] = explode('=', $token, 2);
                $args[$key] = $default;
            } else {
                $args[$token] = null;
            }
        }

        return [
            'arguments' => $args,
            'options'   => $options,
            'flags'     => $flags,
        ];
    }

    abstract public function handle(Input $input, Output $output): int;
}