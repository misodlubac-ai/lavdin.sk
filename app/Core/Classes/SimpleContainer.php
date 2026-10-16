<?php

declare(strict_types=1);

namespace App\Core\Classes;

use Exception;
use ReflectionClass;
use ReflectionNamedType;

use function get_class;
use function is_object;

/**
 * Simple Dependency Injection Container
 * What it does: Manages the instantiation and sharing of class objects (services) across the application.
 * How it does it: Uses PHP Reflection to inspect class constructors and automatically resolve their dependencies.
 */
class SimpleContainer
{
    private array $instances = [];
    private array $bindings = [];
    private array $singletons = [];

    /**
     * Check if a binding or instance exists.
     */
    public function has(string $id): bool
    {
        return isset($this->instances[$id]) || isset($this->bindings[$id]) || class_exists($id);
    }

    /**
     * Register a pre-built instance in the container.
     */
    public function set(string $class, object $instance): void
    {
        $this->instances[$class] = $instance;
    }

    /**
     * Bind an abstract type to a concrete implementation or closure.
     */
    public function bind(string $abstract, $concrete = null): void
    {
        $this->bindings[$abstract] = $concrete ?? $abstract;
    }

    /**
     * Bind an abstract type to be resolved once as a singleton.
     */
    public function singleton(string $abstract, $concrete = null): void
    {
        $this->singletons[$abstract] = true;
        $this->bind($abstract, $concrete);
    }

    /**
     * Retrieve an instance of a class, automatically resolving its dependencies.
     *
     * @template T
     * @param class-string<T> $class
     * @return T
     */
    public function get(string $class)
    {
        // 1. Return cached instance if it exists
        if (isset($this->instances[$class])) {
            return $this->instances[$class];
        }

        if (class_exists($class, false)) {
            $realName = new ReflectionClass($class)->getName();
            if ($realName !== $class && isset($this->instances[$realName])) {
                return $this->instances[$realName];
            }
        }

        // Also check if the requested class is the FQCN, but the instance is stored under an alias
        foreach ($this->instances as $key => $instance) {
            if (is_object($instance) && get_class($instance) === ltrim($class, '\\')) {
                return $instance;
            }
        }

        // 2. Determine concrete implementation
        $concrete = $this->bindings[$class] ?? $class;

        // 3. Resolve closure
        if ($concrete instanceof \Closure) {
            $object = $concrete($this);
        } else {
            // 4. Resolve class via reflection
            if (class_exists($concrete)) {
                $ref = new ReflectionClass($concrete);
                if (!$ref->isInstantiable()) {
                    throw new Exception("Container Error: Class $concrete is not instantiable");
                }

                $constructor = $ref->getConstructor();

                // If there's a constructor, try to resolve its dependencies
                if ($constructor) {
                    $args = [];
                    foreach ($constructor->getParameters() as $param) {
                        $type = $param->getType();

                        // Only resolve named classes
                        if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                            $namedType = $type;
                            $args[] = $this->get($namedType->getName()); // Recursive resolution
                        } else {
                            $args[] = ($param->isDefaultValueAvailable()) ? $param->getDefaultValue() : null;
                        }
                    }
                    $object = $ref->newInstanceArgs($args);
                } else {
                    $object = new $concrete();
                }
            } else {
                // Try App\Models namespace as fallback for unqualified class names
                $fallback = "App\\Models\\$concrete";
                if (class_exists($fallback)) {
                    return $this->get($fallback);
                }
                throw new Exception("Container Error: Class $concrete not found");
            }
        }

        // 5. Cache if singleton (or historically default behavior for all injected objects in SimpleContainer)
        // Previous behavior cached EVERYTHING. We will preserve caching for backwards compatibility if not explicitly a binding,
        // or if explicitly marked as singleton.
        if (isset($this->singletons[$class]) || !isset($this->bindings[$class])) {
            $this->instances[$class] = $object;
        }

        return $object;
    }
}
