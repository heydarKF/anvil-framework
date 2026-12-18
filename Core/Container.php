<?php
declare(strict_types=1);

namespace Core;

use Closure;
use ReflectionClass;
use ReflectionNamedType;
use RuntimeException;

class Container
{
    protected array $bindings  = [];
    protected array $instances = [];
    protected array $aliases   = [];

    /** Classes currently being resolved (for circular dependency detection). */
    protected array $resolving = [];

    /** Singleton bind */
    public function singleton(string $abstract, Closure|string|null $concrete = null): void
    {
        $this->bind($abstract, $concrete, true);
    }

    /** Regular bind */
    public function bind(string $abstract, Closure|string|null $concrete = null, bool $singleton = false): void
    {
        if ($concrete === null) $concrete = $abstract;

        $this->bindings[$abstract] = [
            'concrete'  => $concrete,
            'singleton' => $singleton,
        ];
    }

    public function instance(string $abstract, mixed $instance): void
    {
        $this->instances[$abstract] = $instance;
    }

    public function alias(string $alias, string $abstract): void
    {
        $this->aliases[$alias] = $abstract;
    }

    public function has(string $abstract): bool
    {
        $abstract = $this->resolveAlias($abstract);
        return isset($this->bindings[$abstract]) || isset($this->instances[$abstract]) || class_exists($abstract);
    }

    public function make(string $abstract): mixed
    {
        $abstract = $this->resolveAlias($abstract);

        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }

        // Circular dependency detection
        if (isset($this->resolving[$abstract])) {
            $cycle = implode(' -> ', array_keys($this->resolving)) . ' -> ' . $abstract;
            throw new RuntimeException("Circular dependency detected: [{$cycle}].");
        }

        $concrete = $this->bindings[$abstract]['concrete'] ?? $abstract;

        $object = $concrete instanceof Closure
            ? $this->resolveWithTracking($abstract, fn() => $concrete($this))
            : $this->resolveWithTracking($abstract, fn() => $this->build($concrete));

        if (($this->bindings[$abstract]['singleton'] ?? false) === true) {
            $this->instances[$abstract] = $object;
        }

        return $object;
    }

    /**
     * Resolve a concrete while tracking it on the resolution stack for
     * circular dependency detection.
     */
    protected function resolveWithTracking(string $abstract, \Closure $resolver): mixed
    {
        $this->resolving[$abstract] = true;
        try {
            return $resolver();
        } finally {
            unset($this->resolving[$abstract]);
        }
    }

    /** Autowire via reflection */
    protected function build(string $class): object
    {
        if (!class_exists($class)) {
            throw new RuntimeException("Class [$class] does not exist.");
        }

        $reflection = new ReflectionClass($class);

        if (!$reflection->isInstantiable()) {
            throw new RuntimeException("Class [$class] is not instantiable.");
        }

        $constructor = $reflection->getConstructor();
        if ($constructor === null) return new $class;

        $deps = [];
        foreach ($constructor->getParameters() as $param) {
            $type = $param->getType();

            if (!$type instanceof ReflectionNamedType || $type->isBuiltin()) {
                if ($param->isDefaultValueAvailable()) {
                    $deps[] = $param->getDefaultValue();
                    continue;
                }
                throw new RuntimeException("Cannot resolve parameter \${$param->getName()} in [$class].");
            }

            $deps[] = $this->make($type->getName());
        }

        return $reflection->newInstanceArgs($deps);
    }

    protected function resolveAlias(string $abstract): string
    {
        return $this->aliases[$abstract] ?? $abstract;
    }
}