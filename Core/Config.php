<?php
declare(strict_types=1);

namespace Core;

use RuntimeException;

class Config
{
    protected array $items = [];

    public function __construct(string $configPath, string $env = 'local')
    {
        if (!is_dir($configPath)) {
            throw new RuntimeException("Config directory not found: {$configPath}");
        }

        // ۱. بارگذاری پیکربندی پایه (همه Environments)
        foreach (glob($configPath . '/*.php') as $file) {
            $key = basename($file, '.php');
            $this->items[$key] = require $file;
        }

        // ۲. بارگذاری پیکربندی خاص محیط (مثلاً Config/production/*.php)
        // Complement production base. Merging happens per-file key.
        $envDir = $configPath . '/' . $env;
        if (is_dir($envDir)) {
            foreach (glob($envDir . '/*.php') as $file) {
                $key = basename($file, '.php');
                if (isset($this->items[$key]) && is_array($this->items[$key]) && is_array($required = require $file)) {
                    $this->items[$key] = array_replace_recursive($this->items[$key], $required);
                } else {
                    $this->items[$key] = require $file;
                }
            }
        }
    }

    /** dot notation: config('app.name') */
    public function get(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $value = $this->items;

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    public function set(string $key, mixed $value): void
    {
        $segments = explode('.', $key);
        $ref = &$this->items;

        foreach ($segments as $segment) {
            if (!isset($ref[$segment]) || !is_array($ref[$segment])) {
                $ref[$segment] = [];
            }
            $ref = &$ref[$segment];
        }
        $ref = $value;
    }

    public function all(): array { return $this->items; }
    public function has(string $key): bool { return $this->get($key, '__missing__') !== '__missing__'; }
}