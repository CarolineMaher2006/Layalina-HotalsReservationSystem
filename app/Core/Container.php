<?php
declare(strict_types=1);
namespace App\Core;

use ReflectionClass;
use ReflectionNamedType;

/**
 * Tiny dependency-injection container with constructor autowiring.
 * Interfaces are bound to implementations in config/container.php (Dependency Inversion).
 */
final class Container
{
    private array $bindings = [];
    private array $instances = [];

    public function bind(string $abstract, callable|string $concrete): void
    {
        $this->bindings[$abstract] = $concrete;
    }

    public function instance(string $abstract, object $obj): void
    {
        $this->instances[$abstract] = $obj;
    }

    public function get(string $id): object
    {
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }
        $concrete = $this->bindings[$id] ?? $id;
        $obj = is_callable($concrete) ? $concrete($this) : $this->build($concrete);
        return $this->instances[$id] = $obj; // services are shared within a request
    }

    private function build(string $class): object
    {
        $ref = new ReflectionClass($class);
        $ctor = $ref->getConstructor();
        if (!$ctor) {
            return new $class();
        }
        $args = [];
        foreach ($ctor->getParameters() as $p) {
            $t = $p->getType();
            if ($t instanceof ReflectionNamedType && !$t->isBuiltin()) {
                $args[] = $this->get($t->getName());
            } elseif ($p->isDefaultValueAvailable()) {
                $args[] = $p->getDefaultValue();
            } else {
                throw new \LogicException("Cannot resolve parameter \${$p->getName()} of $class");
            }
        }
        return $ref->newInstanceArgs($args);
    }
}
